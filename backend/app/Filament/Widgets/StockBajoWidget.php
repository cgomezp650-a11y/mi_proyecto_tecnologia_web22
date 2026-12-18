<?php

namespace App\Filament\Widgets;

use App\Models\Producto;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** RF-06: stock crítico por reponer (Agotado / Stock bajo). */
class StockBajoWidget extends TableWidget
{
    protected static ?string $heading = 'Stock crítico por reponer';
    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => Producto::query()->bajoStockMinimo())
            ->columns([
                TextColumn::make('nombre')->label('Producto')->description(fn ($record) => $record->codigo),
                TextColumn::make('stock_actual')->label('Existencias')
                    ->formatStateUsing(fn ($state, $record) => number_format((float) $state, 0, ',', '.') . ' uds · Mínimo ' . number_format((float) $record->stock_minimo, 0, ',', '.')),
                TextColumn::make('situacion')->label('Situación')->badge()
                    ->state(fn ($record) => (float) $record->stock_actual <= 0 ? 'Agotado' : 'Stock bajo')
                    ->color(fn ($state) => $state === 'Agotado' ? 'danger' : 'warning'),
            ])
            ->emptyStateHeading('Sin alertas: todos los productos sobre su stock mínimo')
            ->paginated(false);
    }
}
