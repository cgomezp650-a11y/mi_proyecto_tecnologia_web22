<?php

namespace App\Filament\Resources\Ventas;

use App\Filament\Resources\Ventas\Pages\CreateVenta;
use App\Filament\Resources\Ventas\Pages\ListVentas;
use App\Filament\Resources\Ventas\Pages\ViewVenta;
use App\Exceptions\InventarioException;
use App\Models\Venta;
use App\Models\Cliente;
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

class VentaResource extends Resource
{
    protected static ?string $model = Venta::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::Banknotes;
    protected static ?int $navigationSort = 2;
    protected static ?string $modelLabel = 'venta';
    protected static ?string $pluralModelLabel = 'ventas';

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
            Select::make('id_cliente')->label('Cliente')
                ->options(fn () => Cliente::query()->orderBy('nombre')->pluck('nombre', 'id_cliente'))
                ->searchable()->required(),
            DateTimePicker::make('fecha_venta')->label('Fecha')->default(now())->required(),
            TextInput::make('numero_documento')->label('N.º de documento')->maxLength(50),
            Repeater::make('items')->label('Productos')->columnSpanFull()->minItems(1)->defaultItems(1)
                ->schema([
                    Select::make('id_producto')->label('Producto')->live()
                        ->options(fn () => Producto::where('estado', true)->orderBy('nombre')->pluck('nombre', 'id_producto'))
                        ->searchable()->required()
                        ->helperText(fn ($get) => $get('id_producto') ? static::pista((int) $get('id_producto')) : null),
                    TextInput::make('cantidad')->numeric()->minValue(0.01)->required(),
                ])->columns(2),
        ]);
    }

    /** Stock y costo del lote que saldría primero (PEPS). */
    private static function pista(int $idProducto): string
    {
        $svc = app(InventarioService::class);
        $lote = $svc->lotesDisponibles($idProducto)->first();

        return 'Stock disponible: ' . $svc->stockDisponible($idProducto)
            . ($lote ? ' · Próximo lote a Bs ' . number_format((float) $lote->costo_unitario, 2) . ' c/u' : '');
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('cliente.nombre')->label('Cliente'),
            TextEntry::make('fecha_venta')->label('Fecha')->dateTime('d/m/Y H:i'),
            TextEntry::make('numero_documento')->label('N.º de documento'),
            TextEntry::make('estado')->badge()->color(fn ($state) => $state === 'ANULADA' ? 'danger' : 'success'),
            TextEntry::make('usuario.nombre')->label('Registrado por'),
            TextEntry::make('total')->formatStateUsing(fn ($state) => 'Bs ' . number_format((float) $state, 2)),
            RepeatableEntry::make('detalles')->label('Detalle')->columnSpanFull()->schema([
                TextEntry::make('producto.nombre')->label('Producto'),
                TextEntry::make('cantidad'),
                TextEntry::make('precio_unitario')->label('Valor unit. (PEPS)')->formatStateUsing(fn ($state) => 'Bs ' . number_format((float) $state, 2)),
                TextEntry::make('subtotal')->formatStateUsing(fn ($state) => 'Bs ' . number_format((float) $state, 2)),
            ])->columns(4),
            RepeatableEntry::make('consumos')->label('Lotes consumidos (PEPS)')->columnSpanFull()->table([
                TableColumn::make('Producto'), TableColumn::make('Lote'), TableColumn::make('Cantidad'),
                TableColumn::make('Costo unit.'), TableColumn::make('Subtotal costo'),
            ])->schema([
                TextEntry::make('detalleVenta.producto.nombre'),
                TextEntry::make('id_detalle_compra'),
                TextEntry::make('cantidad_consumida'),
                TextEntry::make('costo_unitario')->formatStateUsing(fn ($state) => 'Bs ' . number_format((float) $state, 2)),
                TextEntry::make('subtotal_costo')->formatStateUsing(fn ($state) => 'Bs ' . number_format((float) $state, 2)),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('fecha_venta', 'desc')
            ->columns([
                TextColumn::make('id_venta')->label('N.º')->sortable(),
                TextColumn::make('fecha_venta')->label('Fecha')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('cliente.nombre')->label('Cliente')->searchable(),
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
                    app(InventarioService::class)->anularVenta($record, auth()->id());
                    Notification::make()->title('venta anulada')->success()->send();
                } catch (InventarioException $e) {
                    Notification::make()->title('No se pudo anular')->body($e->getMessage())->danger()->send();
                }
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListVentas::route('/'),
            'create' => CreateVenta::route('/create'),
            'view' => ViewVenta::route('/{record}'),
        ];
    }
}
