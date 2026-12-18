<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Cada registro es un lote de ingreso PEPS. */
class DetalleCompra extends Model
{
    protected $table = 'detalle_compras';
    protected $primaryKey = 'id_detalle_compra';
    public $timestamps = false;
    protected $fillable = ['id_compra', 'id_producto', 'cantidad', 'costo_unitario', 'subtotal'];
    protected $casts = ['cantidad' => 'decimal:2', 'costo_unitario' => 'decimal:2', 'subtotal' => 'decimal:2'];

    public function compra(): BelongsTo { return $this->belongsTo(Compra::class, 'id_compra'); }
    public function producto(): BelongsTo { return $this->belongsTo(Producto::class, 'id_producto'); }
    public function consumos(): HasMany { return $this->hasMany(DetalleVentaPeps::class, 'id_detalle_compra'); }
}
