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
}
