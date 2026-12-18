<?php

namespace App\Filament\Resources\Proveedores;

use App\Filament\Concerns\SoloAdministrador;
use App\Filament\Resources\Proveedores\Pages\ManageProveedores;
use App\Models\Proveedor;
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

class ProveedorResource extends Resource
{
    use SoloAdministrador;

    protected static ?string $model = Proveedor::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::Truck;
    protected static string|UnitEnum|null $navigationGroup = 'Directorio';
    protected static ?int $navigationSort = 1;
    protected static ?string $modelLabel = 'proveedor';
    protected static ?string $pluralModelLabel = 'proveedores';
    protected static ?string $recordTitleAttribute = 'razon_social';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('razon_social')->label('Razón social')->required()->maxLength(150),
            TextInput::make('nit')->label('NIT')->unique(ignoreRecord: true)->maxLength(20),
            TextInput::make('telefono')->label('Teléfono')->tel()->maxLength(20),
            TextInput::make('correo')->email()->maxLength(100),
            TextInput::make('direccion')->label('Dirección')->maxLength(200)->columnSpanFull(),
            Toggle::make('estado')->label('Activo')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('razon_social')->label('Razón social')->searchable()->sortable(),
                TextColumn::make('nit')->label('NIT')->searchable(),
                TextColumn::make('telefono')->label('Teléfono'),
                TextColumn::make('correo'),
                IconColumn::make('estado')->label('Activo')->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageProveedores::route('/')];
    }
}
