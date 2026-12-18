<?php

namespace App\Filament\Widgets;

use App\Models\Compra;
use App\Models\Producto;
use App\Models\Venta;
use App\Services\InventarioService;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

/** Indicadores clave: valor del inventario PEPS, compras/ventas del mes y alertas. */
class ResumenStatsWidget extends StatsOverviewWidget
{
    protected int|array|null $columns = 4;
    protected ?string $pollingInterval = null;

    private static function bs(float|string|null $v): string
    {
        return 'Bs ' . number_format((float) $v, 2, ',', '.');
    }

    protected function getStats(): array
    {
        $saldo = InventarioService::saldoLoteSql();
        $inv = DB::selectOne(
            "SELECT COALESCE(SUM({$saldo} * dc.costo_unitario),0) AS valor,
                    COALESCE(SUM({$saldo}),0) AS unidades,
                    COALESCE(SUM(CASE WHEN {$saldo} > 0 THEN 1 ELSE 0 END),0) AS lotes
             FROM detalle_compras dc JOIN compras c ON c.id_compra = dc.id_compra AND c.estado = 'REGISTRADA'"
        );

        $desde = now()->startOfMonth();
        $compras = Compra::where('estado', 'REGISTRADA')->where('fecha_compra', '>=', $desde);
        $ventas = Venta::where('estado', 'REGISTRADA')->where('fecha_venta', '>=', $desde);

        $totalVentas = (float) (clone $ventas)->sum('total');
        $costoVentas = (float) DB::table('detalle_venta_peps as p')
            ->join('detalle_ventas as dv', 'dv.id_detalle_venta', '=', 'p.id_detalle_venta')
            ->join('ventas as v', 'v.id_venta', '=', 'dv.id_venta')
            ->where('v.estado', 'REGISTRADA')->where('v.fecha_venta', '>=', $desde)->sum('p.subtotal_costo');
        $margen = $totalVentas > 0 ? ($totalVentas - $costoVentas) / $totalVentas * 100 : 0;

        $alertas = Producto::bajoStockMinimo()->count();

        return [
            Stat::make('Valor inventario PEPS', self::bs($inv->valor))
                ->description(number_format((float) $inv->unidades, 0, ',', '.') . ' unidades en ' . (int) $inv->lotes . ' lotes activos')
                ->icon(Heroicon::Squares2x2),
            Stat::make('Compras del mes', self::bs($compras->sum('total')))
                ->description((clone $compras)->count() . ' órdenes · ' . (clone $compras)->distinct()->count('id_proveedor') . ' proveedores')
                ->icon(Heroicon::ArrowTrendingUp),
            Stat::make('Ventas del mes', self::bs($totalVentas))
                ->description($ventas->count() . ' comprobantes · Margen ' . number_format($margen, 1, ',', '.') . '%')
                ->icon(Heroicon::Banknotes),
            Stat::make('Alertas de stock', $alertas . ' ' . ($alertas === 1 ? 'producto' : 'productos'))
                ->description('Por debajo del mínimo operativo')
                ->icon(Heroicon::ExclamationTriangle)
                ->color($alertas > 0 ? 'danger' : 'success'),
        ];
    }
}
