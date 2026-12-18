<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DetalleVenta extends Model
{
    protected $table = 'detalle_ventas';
    protected $primaryKey = 'id_detalle_venta';
    public $timestamps = false;
    protected $fillable = ['id_venta', 'id_producto', 'cantidad', 'precio_unitario', 'subtotal'];
    protected $casts = ['cantidad' => 'decimal:2', 'precio_unitario' => 'decimal:2', 'subtotal' => 'decimal:2'];

    public function venta(): BelongsTo { return $this->belongsTo(Venta::class, 'id_venta'); }
    public function producto(): BelongsTo { return $this->belongsTo(Producto::class, 'id_producto'); }
    public function consumos(): HasMany { return $this->hasMany(DetalleVentaPeps::class, 'id_detalle_venta'); }
}
