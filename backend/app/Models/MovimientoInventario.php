<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Kardex: registro cronológico de auditoría. */
class MovimientoInventario extends Model
{
    public const ENTRADAS = ['ENTRADA', 'AJUSTE_ENTRADA', 'DEVOLUCION'];
    public const SALIDAS = ['SALIDA', 'AJUSTE_SALIDA'];

    protected $table = 'movimientos_inventario';
    protected $primaryKey = 'id_movimiento';
    public $timestamps = false;
    protected $fillable = ['id_producto', 'id_usuario', 'tipo_movimiento', 'fecha_movimiento', 'cantidad', 'costo_unitario', 'observacion'];
    protected $casts = ['fecha_movimiento' => 'datetime', 'cantidad' => 'decimal:2', 'costo_unitario' => 'decimal:2'];

    public function producto(): BelongsTo { return $this->belongsTo(Producto::class, 'id_producto'); }
    public function usuario(): BelongsTo { return $this->belongsTo(Usuario::class, 'id_usuario'); }

    /** Agrega `saldo`: existencias del producto tras este movimiento (orden cronológico). */
    public function scopeConSaldo($query)
    {
        $in = "'" . implode("','", self::ENTRADAS) . "'";

        return $query->select('movimientos_inventario.*')->selectRaw("(
            SELECT SUM(CASE WHEN m2.tipo_movimiento IN ({$in}) THEN m2.cantidad ELSE -m2.cantidad END)
            FROM movimientos_inventario m2
            WHERE m2.id_producto = movimientos_inventario.id_producto
              AND (m2.fecha_movimiento < movimientos_inventario.fecha_movimiento
                   OR (m2.fecha_movimiento = movimientos_inventario.fecha_movimiento
                       AND m2.id_movimiento <= movimientos_inventario.id_movimiento))
        ) AS saldo");
    }

    public function getValorTotalAttribute(): float
    {
        return round((float) $this->cantidad * (float) $this->costo_unitario, 2);
    }

    /** Nº de lotes PEPS consumidos (solo SALIDA generada por una venta). */
    public function getLotesConsumidosAttribute(): ?int
    {
        if ($this->tipo_movimiento !== 'SALIDA' || ! preg_match('/^Venta #(\d+)/', (string) $this->observacion, $m)) {
            return null;
        }

        return \App\Models\DetalleVentaPeps::whereHas('detalleVenta', fn ($q) => $q
            ->where('id_venta', $m[1])->where('id_producto', $this->id_producto))->count();
    }
}
