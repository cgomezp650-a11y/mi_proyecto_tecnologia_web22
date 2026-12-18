<?php

namespace App\Filament\Resources\Lotes;

use App\Filament\Resources\Lotes\Pages\ListLotes;
use App\Models\DetalleCompra;
use App\Models\Producto;
use App\Services\InventarioService;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/** Lotes PEPS (cada detalle de compra) con su saldo disponible; el más antiguo se vende primero. */
class LoteResource extends Resource
{
    protected static ?string $model = DetalleCompra::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::Squares2x2;
    protected static string|UnitEnum|null $navigationGroup = 'Inventario y PEPS';
    protected static ?int $navigationSort = 2;
    protected static ?string $modelLabel = 'lote';
    protected static ?string $pluralModelLabel = 'Lotes disponibles (PEPS)';
    protected static ?string $slug = 'lotes';

    public static function canCreate(): bool { return false; }
    public static function canEdit(Model $record): bool { return false; }
    public static function canDelete(Model $record): bool { return false; }
    public static function canDeleteAny(): bool { return false; }

    private static function saldoSql(): string
    {
        return str_replace('dc.', 'detalle_compras.', InventarioService::saldoLoteSql());
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->select('detalle_compras.*')
                ->selectRaw(self::saldoSql() . ' AS saldo')
                ->join('compras', 'compras.id_compra', '=', 'detalle_compras.id_compra')
                ->where('compras.estado', 'REGISTRADA')
                ->addSelect('compras.fecha_compra')
                ->orderBy('compras.fecha_compra')->orderBy('detalle_compras.id_detalle_compra'))
            ->columns([
                TextColumn::make('id_detalle_compra')->label('Lote'),
                TextColumn::make('producto.nombre')->label('Producto')->searchable(),
                TextColumn::make('fecha_compra')->label('Fecha de ingreso')->dateTime('d/m/Y H:i'),
                TextColumn::make('cantidad')->label('Cant. inicial'),
                TextColumn::make('saldo')->label('Saldo')->badge()->color(fn ($state) => (float) $state > 0 ? 'success' : 'gray'),
                TextColumn::make('costo_unitario')->label('Costo unit.')->formatStateUsing(fn ($state) => 'Bs ' . number_format((float) $state, 2)),
            ])
            ->filters([
                SelectFilter::make('id_producto')->label('Producto')->searchable()
                    ->options(fn () => Producto::orderBy('nombre')->pluck('nombre', 'id_producto')),
                TernaryFilter::make('con_saldo')->label('Con saldo')->default(true)
                    ->queries(
                        true: fn (Builder $query) => $query->whereRaw(self::saldoSql() . ' > 0'),
                        false: fn (Builder $query) => $query->whereRaw(self::saldoSql() . ' <= 0'),
                        blank: fn (Builder $query) => $query,
                    ),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListLotes::route('/')];
    }
}
