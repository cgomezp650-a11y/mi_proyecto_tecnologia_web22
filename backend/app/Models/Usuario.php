<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Usuario extends Authenticatable implements FilamentUser, HasName
{
    protected $table = 'usuarios';
    protected $primaryKey = 'id_usuario';
    public $timestamps = false;

    protected $fillable = ['nombre', 'usuario', 'password', 'rol', 'estado'];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['estado' => 'boolean', 'password' => 'hashed', 'fecha_registro' => 'datetime'];
    }

    public function esAdministrador(): bool
    {
        return $this->rol === 'ADMINISTRADOR';
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return (bool) $this->estado;
    }

    public function getFilamentName(): string
    {
        return $this->nombre;
    }
}
