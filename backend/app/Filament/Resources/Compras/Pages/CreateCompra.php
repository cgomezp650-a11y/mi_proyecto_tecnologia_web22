<?php

namespace App\Filament\Resources\Compras\Pages;

use App\Exceptions\InventarioException;
use App\Filament\Resources\Compras\CompraResource;
use App\Services\InventarioService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;

class CreateCompra extends CreateRecord
{
    protected static string $resource = CompraResource::class;

    /** La lógica PEPS, el Kardex y la transacción viven en InventarioService. */
    protected function handleRecordCreation(array $data): Model
    {
        try {
            return app(InventarioService::class)->registrarCompra($data, auth()->id());
        } catch (InventarioException $e) {
            Notification::make()->title('No se pudo registrar')->body($e->getMessage())->danger()->send();
            throw new Halt();
        }
    }
}
