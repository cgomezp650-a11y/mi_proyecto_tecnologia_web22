<?php

namespace App\Filament\Resources\Kardex;

use App\Filament\Resources\Kardex\Pages\ListKardex;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/** RF-11 / RF-12: Kardex por producto y rango de fechas (solo lectura). */
class KardexResource extends Resource
{
    protected static ?string $model = MovimientoInventario::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::ClipboardDocumentList;
    protected static string|UnitEnum|null $navigationGroup = 'Inventario y PEPS';
    protected static ?int $navigationSort = 3;
    protected static ?string $modelLabel = 'movimiento';
    protected static ?string $pluralModelLabel = 'Kardex';
    protected static ?string $slug = 'kardex';

    public static function canCreate(): bool { return false; }
    public static function canEdit(Model $record): bool { return false; }
    public static function canDelete(Model $record): bool { return false; }
    public static function canDeleteAny(): bool { return false; }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->conSaldo())
            ->defaultSort('fecha_movimiento', 'desc')
            ->columns([
                TextColumn::make('fecha_movimiento')->label('Fecha')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('producto.nombre')->label('Producto')->searchable(),
                TextColumn::make('tipo_movimiento')->label('Tipo')->badge()
                    ->color(fn ($state) => in_array($state, MovimientoInventario::ENTRADAS, true) ? 'success' : 'warning'),
                TextColumn::make('cantidad')->sortable(),
                TextColumn::make('costo_unitario')->label('Costo unit.')->formatStateUsing(fn ($state) => 'Bs ' . number_format((float) $state, 2)),
                TextColumn::make('valor_total')->label('Valor total')->formatStateUsing(fn ($state) => 'Bs ' . number_format((float) $state, 2)),
                TextColumn::make('saldo')->label('Saldo')->badge()->color('gray'),
                TextColumn::make('observacion')->label('Observación')->wrap(),
                TextColumn::make('usuario.nombre')->label('Usuario'),
            ])
            ->filters([
                SelectFilter::make('id_producto')->label('Producto')->searchable()
                    ->options(fn () => Producto::orderBy('nombre')->pluck('nombre', 'id_producto')),
                SelectFilter::make('tipo_movimiento')->label('Tipo')->options(array_combine(
                    ['ENTRADA', 'SALIDA', 'AJUSTE_ENTRADA', 'AJUSTE_SALIDA', 'DEVOLUCION'],
                    ['Entrada', 'Salida', 'Ajuste entrada', 'Ajuste salida', 'Devolución'],
                )),
                Filter::make('rango')->schema([
                    DatePicker::make('desde'),
                    DatePicker::make('hasta'),
                ])->query(fn (Builder $query, array $data) => $query
                    ->when($data['desde'] ?? null, fn ($q, $d) => $q->whereDate('fecha_movimiento', '>=', $d))
                    ->when($data['hasta'] ?? null, fn ($q, $d) => $q->whereDate('fecha_movimiento', '<=', $d))),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListKardex::route('/')];
    }
}
