<?php

namespace Tests\Feature;

use App\Models\Producto;
use App\Services\InventarioService;
use Database\Seeders\InventarioTelevisoresSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InventarioTelevisoresSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_carga_el_excel_con_los_totales_esperados(): void
    {
        $this->seed(InventarioTelevisoresSeeder::class);
        $this->seed(InventarioTelevisoresSeeder::class); // idempotente

        $this->assertSame(15, Producto::count());
        $this->assertDatabaseCount('detalle_compras', 15);
        $this->assertEquals(464900, DB::table('detalle_compras')->sum(DB::raw('cantidad * costo_unitario')));
        $this->assertSame(99.0, (float) DB::table('detalle_compras')->sum('cantidad'));
        $this->assertSame(['TV-010', 'TV-015'], Producto::bajoStockMinimo()->orderBy('codigo')->pluck('codigo')->all());
        $this->assertSame('12.00', app(InventarioService::class)->stockDisponible(Producto::where('codigo', 'TV-001')->value('id_producto')));
    }
}
