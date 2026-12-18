<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Usuario;
use App\Services\InventarioService;
use App\Services\KardexPepsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Reproduce el ejemplo del Kardex PEPS (imagen de referencia). */
class KardexPepsTest extends TestCase
{
    use RefreshDatabase;

    public function test_kardex_peps_coincide_con_el_ejemplo(): void
    {
        $svc = app(InventarioService::class);
        $u = Usuario::create(['nombre' => 'A', 'usuario' => 'a', 'password' => 'x', 'rol' => 'ADMINISTRADOR'])->id_usuario;
        $p = Producto::create(['codigo' => 'X', 'nombre' => 'X', 'unidad_medida' => 'U'])->id_producto;
        $prov = Proveedor::create(['razon_social' => 'P'])->id_proveedor;
        $cli = Cliente::create(['nombre' => 'C'])->id_cliente;

        $compra = fn ($f, $c, $k) => $svc->registrarCompra(['id_proveedor' => $prov, 'fecha_compra' => "2026-01-$f 08:00:00",
            'items' => [['id_producto' => $p, 'cantidad' => $c, 'costo_unitario' => $k]]], $u);
        $venta = fn ($f, $c) => $svc->registrarVenta(['id_cliente' => $cli, 'fecha_venta' => "2026-01-$f 12:00:00",
            'items' => [['id_producto' => $p, 'cantidad' => $c]]], $u);

        $compra('01', 200, 20);
        $compra('03', 400, 25);
        $v1 = $venta('05', 350);
        $compra('15', 550, 29);
        $venta('20', 560);
        $compra('24', 800, 30);
        $venta('28', 910);

        $this->assertEquals('7750.00', $v1->total); // sin precio: se valora al costo de los lotes

        $k = app(KardexPepsService::class)->construir($p);
        $f = $k['filas'];

        // 1ra venta: 200@20, 150@25, total 350 = 7.750 y saldo 250@25 = 6.250
        $this->assertEquals([200, 20, 4000], $f[2]['sal']);
        $this->assertEquals([150, 25, 3750], $f[3]['sal']);
        $this->assertTrue($f[4]['total']);
        $this->assertEquals([350, 7750 / 350, 7750], $f[4]['sal']);
        $this->assertEquals([250, 25, 6250], $f[4]['sld']);

        // 3ra venta: 240@29 + 670@30 = 910 uds = 27.060 (la imagen muestra 6.860 / 26.960 por un error de tipeo: 240×29 = 6.960) y saldo 130@30 = 3.900
        $ult = end($f);
        $this->assertEquals([910, 27060 / 910, 27060], $ult['sal']);
        $this->assertEquals([130, 30, 3900], $ult['sld']);

        $this->assertEquals([130, 30, 3900], $k['final']['sld']);
        $this->assertEquals(50050, $k['final']['sal'][2]);
        $this->assertEquals(53950, $k['final']['ent'][2]);
    }
}
