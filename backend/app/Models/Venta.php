<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Venta extends Model
{
    protected $table = 'ventas';
    protected $primaryKey = 'id_venta';
    public $timestamps = false;
    protected $fillable = ['id_cliente', 'id_usuario', 'fecha_venta', 'numero_documento', 'total', 'estado'];
    protected $casts = ['fecha_venta' => 'datetime', 'total' => 'decimal:2'];

    public function cliente(): BelongsTo { return $this->belongsTo(Cliente::class, 'id_cliente'); }
    public function usuario(): BelongsTo { return $this->belongsTo(Usuario::class, 'id_usuario'); }
    public function detalles(): HasMany { return $this->hasMany(DetalleVenta::class, 'id_venta'); }
    public function consumos(): HasManyThrough
    {
        return $this->hasManyThrough(DetalleVentaPeps::class, DetalleVenta::class, 'id_venta', 'id_detalle_venta');
    }
}
