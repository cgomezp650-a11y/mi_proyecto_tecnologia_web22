<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Producto extends Model
{
    protected $table = 'productos';
    protected $primaryKey = 'id_producto';
    public $timestamps = false;
    protected $fillable = ['codigo', 'nombre', 'descripcion', 'unidad_medida', 'stock_minimo', 'estado'];
    protected $casts = ['estado' => 'boolean', 'stock_minimo' => 'decimal:2'];

    /** Saldo disponible = suma del saldo de los lotes vigentes (PEPS). */
    public function getStockActualAttribute(): string
    {
        return app(\App\Services\InventarioService::class)->stockDisponible($this->id_producto);
    }

    public function scopeBajoStockMinimo($query)
    {
        $saldo = \App\Services\InventarioService::saldoLoteSql();

        return $query->where('estado', true)->whereRaw(
            "(SELECT COALESCE(SUM({$saldo}),0) FROM detalle_compras dc
              JOIN compras c ON c.id_compra = dc.id_compra AND c.estado = 'REGISTRADA'
              WHERE dc.id_producto = productos.id_producto) <= productos.stock_minimo"
        );
    }
}
