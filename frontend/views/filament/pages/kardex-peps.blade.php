@php
    $n = fn ($v, $d = 2) => number_format((float) $v, $d, ',', '.');
    $q = fn ($v) => number_format((float) $v, 0, ',', '.');
    $f = fn ($c) => $c ? rtrim(mb_strtolower($c->translatedFormat('j-M-y')), '.') : '';
    $celdas = function ($t) use ($n, $q) {
        return $t ? [$q($t[0]), $n($t[1]), $n($t[2])] : ['', '', ''];
    };
@endphp

<x-filament-panels::page>
    <div class="kx-filtros">
        <x-filament::input.wrapper>
            <x-filament::input.select wire:model.live="productoId">
                @foreach ($productos as $id => $nombre)
                    <option value="{{ $id }}">{{ $nombre }}</option>
                @endforeach
            </x-filament::input.select>
        </x-filament::input.wrapper>
        <x-filament::input.wrapper><x-filament::input type="date" wire:model.live="desde" aria-label="Desde" /></x-filament::input.wrapper>
        <x-filament::input.wrapper><x-filament::input type="date" wire:model.live="hasta" aria-label="Hasta" /></x-filament::input.wrapper>
    </div>

    <div class="kx-kardex-wrap">
        <table class="kx-kardex">
            <thead>
                <tr>
                    <th colspan="2" class="kx-h-peps">PEPS</th>
                    <th colspan="3">ENTRADAS</th>
                    <th colspan="3">SALIDAS</th>
                    <th colspan="3">SALDOS</th>
                </tr>
                <tr>
                    <th>FECHA</th><th>CONCEPTO</th>
                    @foreach (range(1, 3) as $_)
                        <th>CANTIDAD</th><th>VALOR UNIDAD</th><th>VALOR TOTAL</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($kardex['filas'] as $fila)
                    @php
                        [$e1, $e2, $e3] = $celdas($fila['ent']);
                        [$s1, $s2, $s3] = $celdas($fila['sal']);
                        [$d1, $d2, $d3] = $celdas($fila['sld']);
                    @endphp
                    <tr>
                        <td class="kx-fecha">{{ $f($fila['fecha']) }}</td>
                        <td class="kx-concepto">{{ $fila['concepto'] }}</td>
                        <td class="{{ $fila['ent'] ? 'kx-val' : '' }}">{{ $e1 }}</td>
                        <td class="{{ $fila['ent'] ? 'kx-val' : '' }}">{{ $e2 }}</td>
                        <td class="{{ $fila['ent'] ? 'kx-val' : '' }}">{{ $e3 }}</td>
                        <td class="{{ $fila['sal'] ? 'kx-val' : '' }} {{ $fila['total'] ? 'kx-total' : '' }}">{{ $s1 }}</td>
                        <td class="{{ $fila['sal'] ? 'kx-val' : '' }} {{ $fila['total'] ? 'kx-total' : '' }}">{{ $s2 }}</td>
                        <td class="{{ $fila['sal'] ? 'kx-val' : '' }} {{ $fila['total'] ? 'kx-total' : '' }}">{{ $s3 }}</td>
                        <td class="{{ $fila['sld'] ? 'kx-val' : '' }} {{ $fila['total'] ? 'kx-total' : '' }}">{{ $d1 }}</td>
                        <td class="{{ $fila['sld'] ? 'kx-val' : '' }} {{ $fila['total'] ? 'kx-total' : '' }}">{{ $d2 }}</td>
                        <td class="{{ $fila['sld'] ? 'kx-val' : '' }} {{ $fila['total'] ? 'kx-total' : '' }}">{{ $d3 }}</td>
                    </tr>
                @empty
                    <tr><td colspan="11" class="kx-vacio">Sin movimientos para este producto en el rango seleccionado.</td></tr>
                @endforelse

                @if ($kardex['final'] && count($kardex['filas']))
                    @php
                        [$e1, $e2, $e3] = $celdas($kardex['final']['ent']);
                        [$s1, $s2, $s3] = $celdas($kardex['final']['sal']);
                        [$d1, $d2, $d3] = $celdas($kardex['final']['sld']);
                    @endphp
                    <tr class="kx-final">
                        <td colspan="2">TOTALES / Inv. Final</td>
                        <td>{{ $e1 }}</td><td></td><td>{{ $e3 }}</td>
                        <td>{{ $s1 }}</td><td></td><td>{{ $s3 }}</td>
                        <td>{{ $d1 }}</td><td>{{ $d2 }}</td><td>{{ $d3 }}</td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>

    <p class="kx-muted">Las ventas se valoran al costo unitario de cada lote (PEPS): primero salen los lotes más antiguos. Las compras y ventas anuladas no se muestran.</p>
</x-filament-panels::page>
