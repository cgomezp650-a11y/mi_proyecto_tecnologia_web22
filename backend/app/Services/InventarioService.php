<?php

namespace App\Services;

use App\Exceptions\InventarioException;
use App\Models\Compra;
use App\Models\DetalleCompra;
use App\Models\DetalleVenta;
use App\Models\DetalleVentaPeps;
use App\Models\MovimientoInventario;
use App\Models\Venta;
use Illuminate\Support\Facades\DB;

/**
 * Lógica PEPS (FIFO). Cada operación corre en una transacción (BEGIN/COMMIT/ROLLBACK)
 * para mantener sincronizado el Kardex (RNF-03).
 *
 * Saldo de un lote = cantidad comprada - consumos en ventas REGISTRADAS.
 * Solo cuentan lotes de compras REGISTRADAS.
 */
class InventarioService
{
    /** Expresión SQL del saldo de un lote (alias de tabla dc = detalle_compras). */
    public static function saldoLoteSql(): string
    {
        return "(dc.cantidad - COALESCE((
            SELECT SUM(p.cantidad_consumida) FROM detalle_venta_peps p
            JOIN detalle_ventas dv ON dv.id_detalle_venta = p.id_detalle_venta
            JOIN ventas v ON v.id_venta = dv.id_venta AND v.estado = 'REGISTRADA'
            WHERE p.id_detalle_compra = dc.id_detalle_compra), 0))";
    }

    /** Lotes con saldo > 0, del más antiguo al más reciente (ORDER BY fecha_compra ASC). */
    public function lotesDisponibles(int $idProducto, bool $bloquear = false)
    {
        $saldo = self::saldoLoteSql();

        $sql = "SELECT dc.id_detalle_compra, dc.costo_unitario, c.fecha_compra, {$saldo} AS saldo
                FROM detalle_compras dc
                JOIN compras c ON c.id_compra = dc.id_compra AND c.estado = 'REGISTRADA'
                WHERE dc.id_producto = ? AND {$saldo} > 0
                ORDER BY c.fecha_compra ASC, dc.id_detalle_compra ASC"
            . ($bloquear && DB::getDriverName() !== 'sqlite' ? ' FOR UPDATE' : '');

        return collect(DB::select($sql, [$idProducto]));
    }

    public function stockDisponible(int $idProducto): string
    {
        $saldo = self::saldoLoteSql();
        $row = DB::selectOne(
            "SELECT COALESCE(SUM({$saldo}),0) AS s FROM detalle_compras dc
             JOIN compras c ON c.id_compra = dc.id_compra AND c.estado = 'REGISTRADA'
             WHERE dc.id_producto = ?",
            [$idProducto]
        );

        return number_format((float) $row->s, 2, '.', '');
    }

    /**
     * @param array{id_proveedor:int,fecha_compra?:mixed,numero_documento?:?string,items:array<int,array{id_producto:int,cantidad:numeric,costo_unitario:numeric}>} $datos
     */
    public function registrarCompra(array $datos, int $idUsuario): Compra
    {
        $this->validarItems($datos['items'] ?? [], 'costo_unitario');

        return DB::transaction(function () use ($datos, $idUsuario) {
            $fecha = $datos['fecha_compra'] ?? now();
            $compra = Compra::create([
                'id_proveedor' => $datos['id_proveedor'],
                'id_usuario' => $idUsuario,
                'fecha_compra' => $fecha,
                'numero_documento' => $datos['numero_documento'] ?? null,
                'total' => 0,
                'estado' => 'REGISTRADA',
            ]);

            $total = '0';
            foreach ($datos['items'] as $item) {
                $subtotal = bcmul((string) $item['cantidad'], (string) $item['costo_unitario'], 2);
                $total = bcadd($total, $subtotal, 2);

                $compra->detalles()->create([
                    'id_producto' => $item['id_producto'],
                    'cantidad' => $item['cantidad'],
                    'costo_unitario' => $item['costo_unitario'],
                    'subtotal' => $subtotal,
                ]);

                $this->kardex($item['id_producto'], $idUsuario, 'ENTRADA', $fecha, $item['cantidad'],
                    $item['costo_unitario'], "Compra #{$compra->id_compra} · " . $compra->proveedor()->value('razon_social'));
            }

            $compra->update(['total' => $total]);

            return $compra->load('detalles');
        });
    }

    /**
     * Registra la venta y consume los lotes más antiguos primero.
     * No recibe precio: cada unidad se valora al costo unitario registrado en su lote
     * (PEPS), por lo que `precio_unitario` queda como el costo promedio de lo consumido.
     *
     * @param array{id_cliente:int,fecha_venta?:mixed,numero_documento?:?string,items:array<int,array{id_producto:int,cantidad:numeric}>} $datos
     */
    public function registrarVenta(array $datos, int $idUsuario): Venta
    {
        $this->validarItems($datos['items'] ?? [], null);

        return DB::transaction(function () use ($datos, $idUsuario) {
            $fecha = $datos['fecha_venta'] ?? now();
            $venta = Venta::create([
                'id_cliente' => $datos['id_cliente'],
                'id_usuario' => $idUsuario,
                'fecha_venta' => $fecha,
                'numero_documento' => $datos['numero_documento'] ?? null,
                'total' => 0,
                'estado' => 'REGISTRADA',
            ]);

            $total = '0';
            foreach ($datos['items'] as $item) {
                $detalle = $venta->detalles()->create([
                    'id_producto' => $item['id_producto'],
                    'cantidad' => $item['cantidad'],
                    'precio_unitario' => 0,
                    'subtotal' => 0,
                ]);

                $costoTotal = $this->consumirLotes($detalle, (string) $item['cantidad']);
                $costoUnit = bcdiv($costoTotal, (string) $item['cantidad'], 2);
                $detalle->update(['precio_unitario' => $costoUnit, 'subtotal' => $costoTotal]);
                $total = bcadd($total, $costoTotal, 2);

                $this->kardex($item['id_producto'], $idUsuario, 'SALIDA', $fecha, $item['cantidad'],
                    $costoUnit, "Venta #{$venta->id_venta} · " . $venta->cliente()->value('nombre'));
            }

            $venta->update(['total' => $total]);

            return $venta->load('detalles.consumos');
        });
    }

    /** Descuenta de los lotes más antiguos; devuelve el costo total (suma de subtotal_costo). */
    private function consumirLotes(DetalleVenta $detalle, string $cantidad): string
    {
        $pendiente = $cantidad;
        $costoTotal = '0';
        $producto = $detalle->producto()->first();

        foreach ($this->lotesDisponibles($detalle->id_producto, true) as $lote) {
            if (bccomp($pendiente, '0', 2) <= 0) {
                break;
            }
            $saldo = number_format((float) $lote->saldo, 2, '.', '');
            $tomar = bccomp($saldo, $pendiente, 2) >= 0 ? $pendiente : $saldo;
            $subCosto = bcmul($tomar, (string) $lote->costo_unitario, 2);

            DetalleVentaPeps::create([
                'id_detalle_venta' => $detalle->id_detalle_venta,
                'id_detalle_compra' => $lote->id_detalle_compra,
                'cantidad_consumida' => $tomar,
                'costo_unitario' => $lote->costo_unitario,
                'subtotal_costo' => $subCosto,
            ]);

            $costoTotal = bcadd($costoTotal, $subCosto, 2);
            $pendiente = bcsub($pendiente, $tomar, 2);
        }

        if (bccomp($pendiente, '0', 2) > 0) {
            $nombre = $producto?->nombre ?? "#{$detalle->id_producto}";
            throw new InventarioException("Stock insuficiente para «{$nombre}»: faltan {$pendiente} unidades.");
        }

        return $costoTotal;
    }

    /** Anula una venta: sus consumos dejan de contar y los lotes recuperan saldo (historial intacto). */
    public function anularVenta(Venta $venta, int $idUsuario): Venta
    {
        return DB::transaction(function () use ($venta, $idUsuario) {
            $venta = Venta::whereKey($venta->getKey())->lockForUpdate()->firstOrFail();
            if ($venta->estado === 'ANULADA') {
                throw new InventarioException('La venta ya está anulada.');
            }

            foreach ($venta->detalles()->with('consumos')->get() as $detalle) {
                $costo = $detalle->consumos->sum('subtotal_costo');
                $costoUnit = $detalle->cantidad > 0 ? round($costo / (float) $detalle->cantidad, 2) : 0;
                $this->kardex($detalle->id_producto, $idUsuario, 'DEVOLUCION', now(), $detalle->cantidad,
                    $costoUnit, "Anulación venta #{$venta->id_venta}");
            }
            $venta->update(['estado' => 'ANULADA']);

            return $venta;
        });
    }

    /** Anula una compra solo si ninguno de sus lotes fue consumido por ventas vigentes. */
    public function anularCompra(Compra $compra, int $idUsuario): Compra
    {
        return DB::transaction(function () use ($compra, $idUsuario) {
            $compra = Compra::whereKey($compra->getKey())->lockForUpdate()->firstOrFail();
            if ($compra->estado === 'ANULADA') {
                throw new InventarioException('La compra ya está anulada.');
            }

            $detalles = $compra->detalles()->get();
            $saldo = self::saldoLoteSql();
            foreach ($detalles as $d) {
                $row = DB::selectOne("SELECT {$saldo} AS saldo FROM detalle_compras dc WHERE dc.id_detalle_compra = ?", [$d->id_detalle_compra]);
                if (bccomp(number_format((float) $row->saldo, 2, '.', ''), (string) $d->cantidad, 2) !== 0) {
                    throw new InventarioException('No se puede anular: parte de esta compra ya fue vendida. Anule primero las ventas asociadas.');
                }
            }

            foreach ($detalles as $d) {
                $this->kardex($d->id_producto, $idUsuario, 'AJUSTE_SALIDA', now(), $d->cantidad,
                    $d->costo_unitario, "Anulación compra #{$compra->id_compra}");
            }
            $compra->update(['estado' => 'ANULADA']);

            return $compra;
        });
    }

    private function kardex(int $idProducto, int $idUsuario, string $tipo, $fecha, $cantidad, $costo, string $obs): void
    {
        MovimientoInventario::create([
            'id_producto' => $idProducto,
            'id_usuario' => $idUsuario,
            'tipo_movimiento' => $tipo,
            'fecha_movimiento' => $fecha,
            'cantidad' => $cantidad,
            'costo_unitario' => $costo,
            'observacion' => $obs,
        ]);
    }

    private function validarItems(array $items, ?string $campoValor): void
    {
        if ($items === []) {
            throw new InventarioException('Debe incluir al menos un producto.');
        }
        foreach ($items as $i) {
            if (! is_numeric($i['cantidad'] ?? null) || (float) $i['cantidad'] <= 0) {
                throw new InventarioException('La cantidad debe ser mayor a 0.');
            }
            if ($campoValor !== null && (! is_numeric($i[$campoValor] ?? null) || (float) $i[$campoValor] < 0)) {
                throw new InventarioException('El costo/precio no puede ser negativo.');
            }
        }
    }
}
