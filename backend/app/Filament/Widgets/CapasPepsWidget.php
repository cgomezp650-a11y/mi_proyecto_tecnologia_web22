<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Kardex\KardexResource;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Services\InventarioService;
use Filament\Widgets\Widget;

/** Capas (lotes) PEPS vigentes de un producto: la primera es la que sale en la próxima venta. */
class CapasPepsWidget extends Widget
{
    protected string $view = 'filament.widgets.capas-peps';
    protected int|string|array $columnSpan = ['default' => 'full', 'xl' => 4];

    public ?int $productoId = null;

    public function mount(): void
    {
        $this->productoId = MovimientoInventario::orderByDesc('fecha_movimiento')->orderByDesc('id_movimiento')->value('id_producto')
            ?? Producto::orderBy('nombre')->value('id_producto');
    }

    protected function getViewData(): array
    {
        $svc = app(InventarioService::class);
        $producto = $this->productoId ? Producto::find($this->productoId) : null;

        return [
            'productos' => Producto::where('estado', true)->orderBy('nombre')->pluck('nombre', 'id_producto'),
            'producto' => $producto,
            'lotes' => $producto ? $svc->lotesDisponibles($producto->id_producto) : collect(),
            'stock' => $producto ? $svc->stockDisponible($producto->id_producto) : '0.00',
            'kardexUrl' => $producto
                ? KardexResource::getUrl('index', ['filters' => ['id_producto' => ['value' => $producto->id_producto]]])
                : KardexResource::getUrl('index'),
        ];
    }
}
