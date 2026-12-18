<?php

namespace App\Filament\Resources\Ventas\Pages;

use App\Exceptions\InventarioException;
use App\Filament\Resources\Ventas\VentaResource;
use App\Services\InventarioService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;

class CreateVenta extends CreateRecord
{
    protected static string $resource = VentaResource::class;

    /** La lógica PEPS, el Kardex y la transacción viven en InventarioService. */
    protected function handleRecordCreation(array $data): Model
    {
        try {
            return app(InventarioService::class)->registrarVenta($data, auth()->id());
        } catch (InventarioException $e) {
            Notification::make()->title('No se pudo registrar')->body($e->getMessage())->danger()->send();
            throw new Halt();
        }
    }
}
