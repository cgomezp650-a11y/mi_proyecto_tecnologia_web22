<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Compras\CompraResource;
use App\Filament\Resources\Ventas\VentaResource;
use App\Filament\Widgets\CapasPepsWidget;
use App\Filament\Widgets\MovimientosRecientesWidget;
use App\Filament\Widgets\ResumenStatsWidget;
use App\Filament\Widgets\StockBajoWidget;
use Filament\Actions\Action;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Icons\Heroicon;

class Dashboard extends BaseDashboard
{
    protected static ?string $navigationLabel = 'Resumen';
    protected static ?string $title = 'Panel general de inventario';

    public function getSubheading(): ?string
    {
        return ucfirst(now()->translatedFormat('F Y')) . ' · Valorización continua bajo método Primeras Entradas, Primeras Salidas (PEPS)';
    }

    public function getColumns(): int|array
    {
        return ['default' => 1, 'xl' => 12];
    }

    public function getWidgets(): array
    {
        return [ResumenStatsWidget::class, MovimientosRecientesWidget::class, CapasPepsWidget::class, StockBajoWidget::class];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('compra')->label('Registrar compra')->icon(Heroicon::ShoppingCart)->color('gray')
                ->url(CompraResource::getUrl('create')),
            Action::make('venta')->label('Registrar venta')->icon(Heroicon::Plus)
                ->url(VentaResource::getUrl('create')),
        ];
    }
}
