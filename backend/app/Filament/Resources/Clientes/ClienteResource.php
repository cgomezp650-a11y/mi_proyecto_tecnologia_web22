<?php

namespace App\Filament\Resources\Clientes;

use App\Filament\Concerns\SoloAdministrador;
use App\Filament\Resources\Clientes\Pages\ManageClientes;
use App\Models\Cliente;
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

class ClienteResource extends Resource
{
    use SoloAdministrador;

    protected static ?string $model = Cliente::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::Users;
    protected static string|UnitEnum|null $navigationGroup = 'Directorio';
    protected static ?int $navigationSort = 2;
    protected static ?string $modelLabel = 'cliente';
    protected static ?string $pluralModelLabel = 'clientes';
    protected static ?string $recordTitleAttribute = 'nombre';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nombre')->required()->maxLength(150),
            TextInput::make('documento')->label('Documento / NIT')->unique(ignoreRecord: true)->maxLength(20),
            TextInput::make('telefono')->label('Teléfono')->tel()->maxLength(20),
            TextInput::make('correo')->email()->maxLength(100),
            TextInput::make('direccion')->label('Dirección')->maxLength(200)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nombre')->searchable()->sortable(),
                TextColumn::make('documento')->searchable(),
                TextColumn::make('telefono')->label('Teléfono'),
                TextColumn::make('correo'),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageClientes::route('/')];
    }
}
