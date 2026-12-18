<?php

namespace App\Filament\Widgets;

use App\Models\MovimientoInventario;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/** Movimientos recientes del Kardex con valor unitario, valor total y saldo corrido. */
class MovimientosRecientesWidget extends TableWidget
{
    protected static ?string $heading = 'Movimientos recientes PEPS';
    protected int|string|array $columnSpan = ['default' => 'full', 'xl' => 8];

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => MovimientoInventario::query()->with('producto')->conSaldo())
            ->defaultSort(fn (Builder $query) => $query->orderByDesc('fecha_movimiento')->orderByDesc('id_movimiento'))
            ->defaultPaginationPageOption(7)
            ->paginationPageOptions([7, 15, 30])
            ->filtersLayout(FiltersLayout::AboveContent)
            ->filters([
                Filter::make('entradas')->label('Entradas')->toggle()
                    ->query(fn (Builder $query) => $query->whereIn('tipo_movimiento', MovimientoInventario::ENTRADAS)),
                Filter::make('salidas')->label('Salidas')->toggle()
                    ->query(fn (Builder $query) => $query->whereIn('tipo_movimiento', MovimientoInventario::SALIDAS)),
            ])
            ->columns([
                TextColumn::make('fecha_movimiento')->label('Fecha')->dateTime('d M')->sortable(),
                TextColumn::make('tipo_movimiento')->label('Tipo')->badge()
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'ENTRADA' => 'Entrada', 'SALIDA' => 'Salida PEPS', 'DEVOLUCION' => 'Devolución',
                        'AJUSTE_ENTRADA' => 'Ajuste +', 'AJUSTE_SALIDA' => 'Ajuste −', default => $state,
                    })
                    ->color(fn ($state) => in_array($state, MovimientoInventario::ENTRADAS, true) ? 'success' : 'warning'),
                TextColumn::make('producto.nombre')->label('Producto y concepto')
                    ->description(fn ($record) => $record->observacion)->wrap(),
                TextColumn::make('cantidad')->label('Cant.')->alignEnd()
                    ->formatStateUsing(fn ($state) => number_format((float) $state, 0, ',', '.')),
                TextColumn::make('costo_unitario')->label('Valor unit.')->alignEnd()
                    ->formatStateUsing(fn ($state) => 'Bs ' . number_format((float) $state, 2, ',', '.'))
                    ->description(fn ($record) => ($n = $record->lotes_consumidos) > 1 ? "{$n} lotes" : null),
                TextColumn::make('valor_total')->label('Valor total')->alignEnd()
                    ->formatStateUsing(fn ($state) => 'Bs ' . number_format((float) $state, 2, ',', '.')),
                TextColumn::make('saldo')->label('Saldo')->alignEnd()
                    ->formatStateUsing(fn ($state) => number_format((float) $state, 0, ',', '.')),
            ]);
    }
}
