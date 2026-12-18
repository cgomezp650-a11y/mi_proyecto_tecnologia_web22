<?php

namespace App\Filament\Resources\Compras;

use App\Filament\Resources\Compras\Pages\CreateCompra;
use App\Filament\Resources\Compras\Pages\ListCompras;
use App\Filament\Resources\Compras\Pages\ViewCompra;
use App\Exceptions\InventarioException;
use App\Models\Compra;
use App\Models\Proveedor;
use App\Models\Producto;
use App\Services\InventarioService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class CompraResource extends Resource
{
    protected static ?string $model = Compra::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::ShoppingCart;
    protected static string|UnitEnum|null $navigationGroup = 'Operaciones';
    protected static ?int $navigationSort = 1;
    protected static ?string $modelLabel = 'compra';
    protected static ?string $pluralModelLabel = 'compras';

    public static function canEdit($record): bool
    {
        return false; // los comprobantes no se editan; se anulan
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('id_proveedor')->label('Proveedor')
                ->options(fn () => Proveedor::query()->where('estado', true)->orderBy('razon_social')->pluck('razon_social', 'id_proveedor'))
                ->searchable()->required(),
            DateTimePicker::make('fecha_compra')->label('Fecha')->default(now())->required(),
            TextInput::make('numero_documento')->label('N.º de documento')->maxLength(50),
            Repeater::make('items')->label('Productos')->columnSpanFull()->minItems(1)->defaultItems(1)
                ->schema([
                    Select::make('id_producto')->label('Producto')->live()
                        ->options(fn () => Producto::where('estado', true)->orderBy('nombre')->pluck('nombre', 'id_producto'))
                        ->searchable()->required(),
                    TextInput::make('cantidad')->numeric()->minValue(0.01)->required(),
                    TextInput::make('costo_unitario')->label('Costo unitario')->numeric()->minValue(0)->prefix('Bs')->required(),
                ])->columns(3),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('proveedor.razon_social')->label('Proveedor'),
            TextEntry::make('fecha_compra')->label('Fecha')->dateTime('d/m/Y H:i'),
            TextEntry::make('numero_documento')->label('N.º de documento'),
            TextEntry::make('estado')->badge()->color(fn ($state) => $state === 'ANULADA' ? 'danger' : 'success'),
            TextEntry::make('usuario.nombre')->label('Registrado por'),
            TextEntry::make('total')->formatStateUsing(fn ($state) => 'Bs ' . number_format((float) $state, 2)),
            RepeatableEntry::make('detalles')->label('Detalle')->columnSpanFull()->schema([
                TextEntry::make('producto.nombre')->label('Producto'),
                TextEntry::make('cantidad'),
                TextEntry::make('costo_unitario')->label('Costo unitario')->formatStateUsing(fn ($state) => 'Bs ' . number_format((float) $state, 2)),
                TextEntry::make('subtotal')->formatStateUsing(fn ($state) => 'Bs ' . number_format((float) $state, 2)),
            ])->columns(4),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('fecha_compra', 'desc')
            ->columns([
                TextColumn::make('id_compra')->label('N.º')->sortable(),
                TextColumn::make('fecha_compra')->label('Fecha')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('proveedor.razon_social')->label('Proveedor')->searchable(),
                TextColumn::make('numero_documento')->label('Documento')->searchable(),
                TextColumn::make('total')->formatStateUsing(fn ($state) => 'Bs ' . number_format((float) $state, 2))->sortable(),
                TextColumn::make('estado')->badge()->color(fn ($state) => $state === 'ANULADA' ? 'danger' : 'success'),
            ])
            ->filters([SelectFilter::make('estado')->options(['REGISTRADA' => 'Registrada', 'ANULADA' => 'Anulada'])])
            ->recordActions([ViewAction::make(), static::anularAction()]);
    }

    public static function anularAction(): Action
    {
        return Action::make('anular')->label('Anular')->icon(Heroicon::XCircle)->color('danger')
            ->visible(fn ($record) => auth()->user()?->esAdministrador() && $record->estado === 'REGISTRADA')
            ->requiresConfirmation()
            ->modalDescription('Se revertirá el impacto en el inventario sin borrar el historial.')
            ->action(function ($record) {
                try {
                    app(InventarioService::class)->anularCompra($record, auth()->id());
                    Notification::make()->title('compra anulada')->success()->send();
                } catch (InventarioException $e) {
                    Notification::make()->title('No se pudo anular')->body($e->getMessage())->danger()->send();
                }
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCompras::route('/'),
            'create' => CreateCompra::route('/create'),
            'view' => ViewCompra::route('/{record}'),
        ];
    }
}
