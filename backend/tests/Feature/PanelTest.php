<?php

namespace Tests\Feature;

use App\Filament\Resources\Compras\Pages\CreateCompra;
use App\Filament\Resources\Compras\Pages\ListCompras;
use App\Filament\Resources\Kardex\Pages\ListKardex;
use App\Filament\Resources\Lotes\Pages\ListLotes;
use App\Filament\Resources\Productos\Pages\ManageProductos;
use App\Filament\Resources\Ventas\Pages\CreateVenta;
use App\Filament\Resources\Ventas\Pages\ListVentas;
use App\Filament\Resources\Ventas\Pages\ViewVenta;
use App\Models\Cliente;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Usuario;
use App\Models\Venta;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Filament::setCurrentPanel('admin');
        $this->actingAs(Usuario::where('usuario', 'admin')->first());
    }

    public function test_login_page_y_dashboard(): void
    {
        auth()->logout();
        $this->get('/admin/login')->assertOk()->assertSee('Usuario');
        $this->actingAs(Usuario::where('usuario', 'admin')->first());
        $this->get('/admin')->assertOk();
    }

    public function test_flujo_compra_venta_desde_el_panel(): void
    {
        $prod = Producto::where('codigo', 'TV-LED-32')->first();
        $prov = Proveedor::first();
        $cli = Cliente::first();

        Livewire::test(CreateCompra::class)
            ->fillForm([
                'id_proveedor' => $prov->id_proveedor,
                'items' => [['id_producto' => $prod->id_producto, 'cantidad' => 10, 'costo_unitario' => 400]],
            ])->call('create')->assertHasNoFormErrors();

        Livewire::test(CreateVenta::class)
            ->fillForm([
                'id_cliente' => $cli->id_cliente,
                'items' => [['id_producto' => $prod->id_producto, 'cantidad' => 4, 'precio_unitario' => 700]],
            ])->call('create')->assertHasNoFormErrors();

        $this->assertSame('6.00', $prod->stock_actual);

        // Renderizar tablas/vistas de Filament requiere ext-intl (obligatoria en producción).
        if (! extension_loaded('intl')) {
            $this->markTestIncomplete('ext-intl no instalada: se omiten las comprobaciones de renderizado.');
        }

        Livewire::test(ListCompras::class)->assertOk();
        Livewire::test(ListVentas::class)->assertOk();
        Livewire::test(ViewVenta::class, ['record' => Venta::first()->getKey()])->assertOk();
        Livewire::test(ListKardex::class)->assertOk()->assertCountTableRecords(2);
        Livewire::test(ListLotes::class)->assertOk()->assertCountTableRecords(1);
        Livewire::test(ManageProductos::class)->assertOk();
    }

    public function test_venta_sin_stock_no_se_registra(): void
    {
        $prod = Producto::first();
        Livewire::test(CreateVenta::class)
            ->fillForm([
                'id_cliente' => Cliente::first()->id_cliente,
                'items' => [['id_producto' => $prod->id_producto, 'cantidad' => 1, 'precio_unitario' => 700]],
            ])->call('create');

        $this->assertDatabaseCount('ventas', 0);
    }

    public function test_almacenero_no_ve_usuarios(): void
    {
        $this->actingAs(Usuario::where('usuario', 'almacen')->first());
        $this->get('/admin/usuarios')->assertForbidden();
    }
}
