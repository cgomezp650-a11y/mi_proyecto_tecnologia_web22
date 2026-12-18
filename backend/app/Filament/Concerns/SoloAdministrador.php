<?php

namespace App\Filament\Concerns;

use Illuminate\Database\Eloquent\Model;

/** Solo ADMINISTRADOR puede crear/editar; ALMACENERO solo consulta. */
trait SoloAdministrador
{
    protected static function esAdmin(): bool
    {
        return (bool) auth()->user()?->esAdministrador();
    }

    public static function canCreate(): bool
    {
        return static::esAdmin();
    }

    public static function canEdit(Model $record): bool
    {
        return static::esAdmin();
    }

    public static function canDelete(Model $record): bool
    {
        return false; // baja lógica con el campo estado; hay claves foráneas
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }
}
