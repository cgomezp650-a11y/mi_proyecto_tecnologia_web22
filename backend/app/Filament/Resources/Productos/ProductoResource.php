<?php

namespace App\Filament\Resources\Productos;

use App\Filament\Concerns\SoloAdministrador;
use App\Filament\Resources\Productos\Pages\ManageProductos;
use App\Models\Producto;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class ProductoResource extends Resource
{
    use SoloAdministrador;

    protected static ?string $model = Producto::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::Tv;
    protected static string|UnitEnum|null $navigationGroup = 'Inventario y PEPS';
    protected static ?int $navigationSort = 1;
    protected static ?string $modelLabel = 'producto';
    protected static ?string $pluralModelLabel = 'productos';
    protected static ?string $recordTitleAttribute = 'nombre';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('codigo')->label('Código')->required()->unique(ignoreRecord: true)->maxLength(30),
            TextInput::make('nombre')->required()->maxLength(150),
            TextInput::make('unidad_medida')->label('Unidad de medida')->default('Unidad')->required()->maxLength(30),
            TextInput::make('stock_minimo')->label('Stock mínimo')->numeric()->minValue(0)->default(0)->required(),
            Textarea::make('descripcion')->label('Descripción')->columnSpanFull(),
            Toggle::make('estado')->label('Activo')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('codigo')->label('Código')->searchable()->sortable(),
                TextColumn::make('nombre')->searchable()->sortable(),
                TextColumn::make('stock_actual')->label('Stock actual')->badge()
                    ->color(fn ($record) => (float) $record->stock_actual <= (float) $record->stock_minimo ? 'danger' : 'success'),
                TextColumn::make('stock_minimo')->label('Stock mínimo'),
                TextColumn::make('unidad_medida')->label('Unidad'),
                IconColumn::make('estado')->label('Activo')->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageProductos::route('/')];
    }
}
