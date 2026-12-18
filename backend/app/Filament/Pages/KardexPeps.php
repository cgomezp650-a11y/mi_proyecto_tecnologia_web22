<?php

namespace App\Filament\Pages;

use App\Models\Producto;
use App\Services\KardexPepsService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Url;
use UnitEnum;

/** Kardex PEPS por producto: Entradas | Salidas (por lote) | Saldos. */
class KardexPeps extends Page
{
    protected string $view = 'filament.pages.kardex-peps';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::ClipboardDocumentList;
    protected static string|UnitEnum|null $navigationGroup = 'Inventario y PEPS';
    protected static ?int $navigationSort = 3;
    protected static ?string $navigationLabel = 'Kardex';
    protected static ?string $title = 'Kardex PEPS';
    protected static ?string $slug = 'kardex';

    #[Url(as: 'producto')]
    public ?int $productoId = null;
    #[Url]
    public ?string $desde = null;
    #[Url]
    public ?string $hasta = null;

    public function mount(): void
    {
        $this->productoId ??= Producto::where('estado', true)->orderBy('nombre')->value('id_producto');
    }

    protected function getViewData(): array
    {
        $kardex = $this->productoId
            ? app(KardexPepsService::class)->construir(
                $this->productoId,
                $this->desde ? Carbon::parse($this->desde) : null,
                $this->hasta ? Carbon::parse($this->hasta) : null,
            )
            : ['filas' => [], 'final' => null];

        return [
            'productos' => Producto::orderBy('nombre')->pluck('nombre', 'id_producto'),
            'producto' => $this->productoId ? Producto::find($this->productoId) : null,
            'kardex' => $kardex,
        ];
    }
}
