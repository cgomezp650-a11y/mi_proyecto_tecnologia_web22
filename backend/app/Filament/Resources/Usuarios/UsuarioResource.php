<?php

namespace App\Filament\Resources\Usuarios;

use App\Filament\Concerns\SoloAdministrador;
use App\Filament\Resources\Usuarios\Pages\ManageUsuarios;
use App\Models\Usuario;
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

class UsuarioResource extends Resource
{
    use SoloAdministrador;

    protected static ?string $model = Usuario::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::UserGroup;
    protected static string|UnitEnum|null $navigationGroup = 'Administración';
    protected static ?int $navigationSort = 1;
    protected static ?string $modelLabel = 'usuario';
    protected static ?string $pluralModelLabel = 'usuarios';
    protected static ?string $recordTitleAttribute = 'nombre';

    public static function canViewAny(): bool
    {
        return static::esAdmin();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nombre')->required()->maxLength(100),
            TextInput::make('usuario')->required()->unique(ignoreRecord: true)->maxLength(50),
            TextInput::make('password')->label('Contraseña')->password()->revealable()
                ->required(fn (string $operation) => $operation === 'create')
                ->dehydrated(fn ($state) => filled($state))
                ->minLength(6)->maxLength(255),
            Select::make('rol')->options(['ADMINISTRADOR' => 'Administrador', 'ALMACENERO' => 'Almacenero'])->required(),
            Toggle::make('estado')->label('Activo')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nombre')->searchable(),
                TextColumn::make('usuario')->searchable(),
                TextColumn::make('rol')->badge(),
                IconColumn::make('estado')->label('Activo')->boolean(),
                TextColumn::make('fecha_registro')->label('Registro')->dateTime('d/m/Y H:i'),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageUsuarios::route('/')];
    }
}
