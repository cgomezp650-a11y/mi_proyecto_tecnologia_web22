<?php

namespace Tests\Feature;

use App\Exceptions\InventarioException;
use App\Models\Cliente;
use App\Models\DetalleVentaPeps;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Usuario;
use App\Services\InventarioService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PepsTest extends TestCase
{
    use RefreshDatabase;

    private InventarioService $svc;
    private Usuario $user;
    private Producto $tv;
    private Proveedor $prov;
    private Cliente $cli;

    protected function setUp(): void
    {
        parent::setUp();
        $this->svc = app(InventarioService::class);
        $this->user = Usuario::create(['nombre' => 'A', 'usuario' => 'a', 'password' => 'x', 'rol' => 'ADMINISTRADOR']);
        $this->tv = Producto::create(['codigo' => 'TV1', 'nombre' => 'TV 50', 'unidad_medida' => 'Unidad', 'stock_minimo' => 3]);
        $this->prov = Proveedor::create(['razon_social' => 'P']);
        $this->cli = Cliente::create(['nombre' => 'C']);
    }

    private function compra(string $fecha, $cant, $costo)
    {
        return $this->svc->registrarCompra([
            'id_proveedor' => $this->prov->id_proveedor, 'fecha_compra' => $fecha,
            'items' => [['id_producto' => $this->tv->id_producto, 'cantidad' => $cant, 'costo_unitario' => $costo]],
        ], $this->user->id_usuario);
    }

    private function venta($cant)
    {
        return $this->svc->registrarVenta([
            'id_cliente' => $this->cli->id_cliente,
            'items' => [['id_producto' => $this->tv->id_producto, 'cantidad' => $cant]],
        ], $this->user->id_usuario);
    }

    public function test_consume_lotes_mas_antiguos_primero_y_calcula_costo(): void
    {
        $this->compra('2026-01-01 10:00:00', 5, 500);   // lote viejo
        $this->compra('2026-02-01 10:00:00', 5, 600);   // lote nuevo

        $venta = $this->venta(7);

        $consumos = DetalleVentaPeps::orderBy('id_consumo')->get();
        $this->assertCount(2, $consumos);
        $this->assertEquals(5, $consumos[0]->cantidad_consumida);
        $this->assertEquals(500, $consumos[0]->costo_unitario);
        $this->assertEquals(2, $consumos[1]->cantidad_consumida);
        $this->assertEquals(600, $consumos[1]->costo_unitario);
        $this->assertEquals(2500 + 1200, $consumos->sum('subtotal_costo'));
        $this->assertEquals('3700.00', $venta->total); // sin precio: se valora al costo de los lotes (5×500 + 2×600)
        $this->assertEquals('528.57', $venta->detalles->first()->precio_unitario);
        $this->assertEquals('3.00', $this->svc->stockDisponible($this->tv->id_producto));
    }

    public function test_kardex_se_sincroniza(): void
    {
        $this->compra('2026-01-01 10:00:00', 5, 500);
        $this->venta(2);

        $tipos = MovimientoInventario::orderBy('id_movimiento')->pluck('tipo_movimiento')->all();
        $this->assertSame(['ENTRADA', 'SALIDA'], $tipos);
    }

    public function test_stock_insuficiente_hace_rollback(): void
    {
        $this->compra('2026-01-01 10:00:00', 2, 500);

        try {
            $this->venta(5);
            $this->fail('Debió lanzar excepción');
        } catch (InventarioException) {
        }

        $this->assertDatabaseCount('ventas', 0);
        $this->assertDatabaseCount('detalle_venta_peps', 0);
        $this->assertSame('2.00', $this->svc->stockDisponible($this->tv->id_producto));
    }

    public function test_anular_venta_devuelve_saldo_a_los_lotes(): void
    {
        $this->compra('2026-01-01 10:00:00', 5, 500);
        $venta = $this->venta(4);
        $this->assertSame('1.00', $this->svc->stockDisponible($this->tv->id_producto));

        $this->svc->anularVenta($venta, $this->user->id_usuario);

        $this->assertSame('5.00', $this->svc->stockDisponible($this->tv->id_producto));
        $this->assertDatabaseCount('detalle_venta_peps', 1); // historial intacto
        $this->assertDatabaseHas('movimientos_inventario', ['tipo_movimiento' => 'DEVOLUCION']);
    }

    public function test_no_anula_compra_con_lotes_vendidos(): void
    {
        $compra = $this->compra('2026-01-01 10:00:00', 5, 500);
        $this->venta(1);

        $this->expectException(InventarioException::class);
        $this->svc->anularCompra($compra, $this->user->id_usuario);
    }

    public function test_anular_compra_sin_ventas(): void
    {
        $compra = $this->compra('2026-01-01 10:00:00', 5, 500);
        $this->svc->anularCompra($compra, $this->user->id_usuario);

        $this->assertSame('0.00', $this->svc->stockDisponible($this->tv->id_producto));
        $this->assertSame('ANULADA', $compra->fresh()->estado);
    }

    public function test_alerta_stock_minimo(): void
    {
        $this->compra('2026-01-01 10:00:00', 5, 500);
        $this->assertCount(0, Producto::bajoStockMinimo()->get());
        $this->venta(3); // quedan 2 <= minimo 3
        $this->assertCount(1, Producto::bajoStockMinimo()->get());
    }
}
