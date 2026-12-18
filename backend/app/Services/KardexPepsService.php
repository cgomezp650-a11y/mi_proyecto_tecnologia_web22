<?php

namespace App\Services;

use App\Models\DetalleCompra;
use App\Models\DetalleVenta;
use Illuminate\Support\Carbon;

/**
 * Kardex PEPS con el formato contable clásico: ENTRADAS | SALIDAS (una línea por lote
 * consumido + fila de total) | SALDOS (capas de lote que quedan).
 * Se reconstruye de compras y ventas REGISTRADAS y de los consumos de detalle_venta_peps.
 */
class KardexPepsService
{
    /**
     * @return array{filas: list<array>, final: array{ent: array, sal: array, sld: array}}
     */
    public function construir(int $idProducto, ?Carbon $desde = null, ?Carbon $hasta = null): array
    {
        $eventos = [];

        foreach (DetalleCompra::with('compra.proveedor')->where('id_producto', $idProducto)
            ->whereHas('compra', fn ($q) => $q->where('estado', 'REGISTRADA'))->get() as $lote) {
            $eventos[] = ['fecha' => $lote->compra->fecha_compra, 'orden' => 0, 'id' => $lote->id_detalle_compra, 'lote' => $lote];
        }
        foreach (DetalleVenta::with(['venta.cliente', 'consumos.lote'])->where('id_producto', $idProducto)
            ->whereHas('venta', fn ($q) => $q->where('estado', 'REGISTRADA'))->get() as $det) {
            $eventos[] = ['fecha' => $det->venta->fecha_venta, 'orden' => 1, 'id' => $det->id_detalle_venta, 'det' => $det];
        }
        usort($eventos, fn ($a, $b) => [$a['fecha'], $a['orden'], $a['id']] <=> [$b['fecha'], $b['orden'], $b['id']]);

        $capas = [];   // id_lote => ['cant', 'costo', 'fecha']
        $filas = [];
        $totEntC = $totEntV = $totSalC = $totSalV = 0.0;

        foreach ($eventos as $e) {
            $visible = (! $desde || $e['fecha']->gte($desde->copy()->startOfDay()))
                && (! $hasta || $e['fecha']->lte($hasta->copy()->endOfDay()));

            if ($e['orden'] === 0) {
                $l = $e['lote'];
                $cant = (float) $l->cantidad;
                $costo = (float) $l->costo_unitario;
                $capas[$l->id_detalle_compra] = ['cant' => $cant, 'costo' => $costo];

                if ($visible) {
                    $totEntC += $cant;
                    $totEntV += $cant * $costo;
                    $filas[] = [
                        'tipo' => 'entrada', 'fecha' => $e['fecha'],
                        'concepto' => 'Compra #' . $l->id_compra . ' · ' . $l->compra->proveedor->razon_social,
                        'ent' => [$cant, $costo, round($cant * $costo, 2)],
                        'sal' => null, 'total' => false,
                        'sld' => [$cant, $costo, round($cant * $costo, 2)],
                    ];
                }

                continue;
            }

            $d = $e['det'];
            $lineas = [];
            $sumC = $sumV = 0.0;
            foreach ($d->consumos->sortBy(fn ($c) => $c->lote->compra->fecha_compra . sprintf('%010d', $c->id_detalle_compra)) as $c) {
                $cant = (float) $c->cantidad_consumida;
                $costo = (float) $c->costo_unitario;
                $lineas[] = [$cant, $costo, round($cant * $costo, 2)];
                $sumC += $cant;
                $sumV += $cant * $costo;
                if (isset($capas[$c->id_detalle_compra])) {
                    $capas[$c->id_detalle_compra]['cant'] -= $cant;
                }
            }
            $capas = array_filter($capas, fn ($c) => $c['cant'] > 0.0001);

            if (! $visible) {
                continue;
            }
            $totSalC += $sumC;
            $totSalV += $sumV;

            $restantes = array_map(fn ($c) => [$c['cant'], $c['costo'], round($c['cant'] * $c['costo'], 2)], array_values($capas));
            $concepto = 'Venta #' . $d->id_venta . ' · ' . $d->venta->cliente->nombre;
            $n = count($lineas);

            foreach ($lineas as $i => $ln) {
                $filas[] = ['tipo' => 'salida', 'fecha' => $i === 0 ? $e['fecha'] : null, 'concepto' => $i === 0 ? $concepto : null,
                    'ent' => null, 'sal' => $ln, 'total' => false, 'sld' => null];
            }
            // fila de total + capas restantes (la primera capa va en la fila de total)
            $filas[] = ['tipo' => 'salida', 'fecha' => null, 'concepto' => null, 'ent' => null,
                'sal' => [$sumC, $sumV / max($sumC, 0.0001), round($sumV, 2)], 'total' => true, 'sld' => $restantes[0] ?? null];
            foreach (array_slice($restantes, 1) as $r) {
                $filas[] = ['tipo' => 'saldo', 'fecha' => null, 'concepto' => null, 'ent' => null, 'sal' => null, 'total' => false, 'sld' => $r];
            }
        }

        $saldoC = array_sum(array_column($capas, 'cant'));
        $saldoV = array_sum(array_map(fn ($c) => $c['cant'] * $c['costo'], $capas));

        return [
            'filas' => $filas,
            'final' => [
                'ent' => [$totEntC, $totEntC > 0 ? $totEntV / $totEntC : 0, round($totEntV, 2)],
                'sal' => [$totSalC, $totSalC > 0 ? $totSalV / $totSalC : 0, round($totSalV, 2)],
                'sld' => [$saldoC, $saldoC > 0 ? $saldoV / $saldoC : 0, round($saldoV, 2)],
            ],
        ];
    }
}
