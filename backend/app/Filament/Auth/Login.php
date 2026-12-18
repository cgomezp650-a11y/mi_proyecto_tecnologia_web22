<?php

namespace App\Filament\Auth;

use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Illuminate\Validation\ValidationException;

/** Inicio de sesión con el campo `usuario` (no email) y solo usuarios activos. */
class Login extends BaseLogin
{
    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('usuario')->label('Usuario')->required()
            ->autocomplete('username')->autofocus()->extraInputAttributes(['tabindex' => 1]);
    }

    protected function getCredentialsFromFormData(array $data): array
    {
        return ['usuario' => $data['usuario'], 'password' => $data['password'], 'estado' => true];
    }

    protected function throwFailureValidationException(): never
    {
        throw ValidationException::withMessages(['data.usuario' => __('filament-panels::auth/pages/login.messages.failed')]);
    }
}
