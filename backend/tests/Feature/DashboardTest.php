<?php

namespace Tests\Feature;

use App\Filament\Widgets\CapasPepsWidget;
use App\Filament\Widgets\MovimientosRecientesWidget;
use App\Filament\Widgets\ResumenStatsWidget;
use App\Filament\Widgets\StockBajoWidget;
use App\Models\Usuario;
use Database\Seeders\DemoSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
        Filament::setCurrentPanel('admin');
        $this->actingAs(Usuario::where('usuario', 'admin')->first());
    }

    public function test_dashboard_y_widgets_se_renderizan_con_datos(): void
    {
        $this->get('/admin')->assertOk()->assertSee('Panel general de inventario');

        Livewire::test(ResumenStatsWidget::class)->assertOk()->assertSee('Valor inventario PEPS')->assertSee('Alertas de stock');
        Livewire::test(MovimientosRecientesWidget::class)->assertOk();
        Livewire::test(CapasPepsWidget::class)->assertOk()->assertSee('Próxima salida toma Lote');
        Livewire::test(StockBajoWidget::class)->assertOk()->assertSee('Agotado')->assertSee('Stock bajo');
    }

    public function test_datos_demo_son_consistentes(): void
    {
        $this->assertDatabaseCount('compras', 6);
        $this->assertDatabaseCount('ventas', 9);
        $this->assertSame(2, \App\Models\Compra::where('estado', 'ANULADA')->count() + \App\Models\Venta::where('estado', 'ANULADA')->count());
    }
}
