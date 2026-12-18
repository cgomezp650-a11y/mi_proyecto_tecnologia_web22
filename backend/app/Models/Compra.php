<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Compra extends Model
{
    protected $table = 'compras';
    protected $primaryKey = 'id_compra';
    public $timestamps = false;
    protected $fillable = ['id_proveedor', 'id_usuario', 'fecha_compra', 'numero_documento', 'total', 'estado'];
    protected $casts = ['fecha_compra' => 'datetime', 'total' => 'decimal:2'];

    public function proveedor(): BelongsTo { return $this->belongsTo(Proveedor::class, 'id_proveedor'); }
    public function usuario(): BelongsTo { return $this->belongsTo(Usuario::class, 'id_usuario'); }
    public function detalles(): HasMany { return $this->hasMany(DetalleCompra::class, 'id_compra'); }
}
