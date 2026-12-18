<x-filament-widgets::widget>
    <x-filament::section heading="Capas PEPS activas">
        <x-filament::input.wrapper>
            <x-filament::input.select wire:model.live="productoId">
                @foreach ($productos as $id => $nombre)
                    <option value="{{ $id }}">{{ $nombre }}</option>
                @endforeach
            </x-filament::input.select>
        </x-filament::input.wrapper>

        @if ($producto)
            <p class="kx-muted">{{ $producto->codigo }} · Stock total: {{ number_format((float) $stock, 0, ',', '.') }} uds</p>

            <div class="kx-capas">
                @forelse ($lotes as $i => $lote)
                    <div class="kx-capa {{ $i === 0 ? 'kx-capa-next' : '' }}">
                        <div>
                            <strong>Lote #L-{{ $lote->id_detalle_compra }}</strong>
                            <div class="kx-muted">Ingreso {{ \Illuminate\Support\Carbon::parse($lote->fecha_compra)->translatedFormat('d M') }} · Bs {{ number_format((float) $lote->costo_unitario, 2, ',', '.') }} c/u</div>
                        </div>
                        <div class="kx-capa-num">
                            <strong>{{ number_format((float) $lote->saldo, 0, ',', '.') }} uds</strong>
                            <div class="kx-muted">Bs {{ number_format((float) $lote->saldo * (float) $lote->costo_unitario, 2, ',', '.') }}</div>
                        </div>
                    </div>
                @empty
                    <p class="kx-muted">Sin lotes con saldo para este producto.</p>
                @endforelse
            </div>

            @if ($lotes->isNotEmpty())
                <p class="kx-next">Próxima salida toma Lote #L-{{ $lotes->first()->id_detalle_compra }}</p>
            @endif

            <x-filament::link :href="$kardexUrl" icon="heroicon-m-arrow-right" icon-position="after">Ver Kardex</x-filament::link>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
