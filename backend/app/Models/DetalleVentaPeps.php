<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetalleVentaPeps extends Model
{
    protected $table = 'detalle_venta_peps';
    protected $primaryKey = 'id_consumo';
    public $timestamps = false;
    protected $fillable = ['id_detalle_venta', 'id_detalle_compra', 'cantidad_consumida', 'costo_unitario', 'subtotal_costo'];
    protected $casts = ['cantidad_consumida' => 'decimal:2', 'costo_unitario' => 'decimal:2', 'subtotal_costo' => 'decimal:2'];

    public function detalleVenta(): BelongsTo { return $this->belongsTo(DetalleVenta::class, 'id_detalle_venta'); }
    public function lote(): BelongsTo { return $this->belongsTo(DetalleCompra::class, 'id_detalle_compra'); }
}
