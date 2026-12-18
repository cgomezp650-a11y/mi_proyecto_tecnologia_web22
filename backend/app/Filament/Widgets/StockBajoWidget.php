<?php

namespace App\Filament\Widgets;

use App\Models\Producto;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** RF-06: alertas de stock mínimo. */
class StockBajoWidget extends TableWidget
{
    protected static ?string $heading = 'Alertas de stock mínimo';
    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => Producto::query()->bajoStockMinimo())
            ->columns([
                TextColumn::make('codigo')->label('Código'),
                TextColumn::make('nombre'),
                TextColumn::make('stock_actual')->label('Stock actual')->badge()->color('danger'),
                TextColumn::make('stock_minimo')->label('Stock mínimo'),
            ])
            ->emptyStateHeading('Sin alertas: todos los productos sobre su stock mínimo')
            ->paginated(false);
    }
}
