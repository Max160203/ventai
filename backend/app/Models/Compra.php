<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Compra extends Model
{
    public $timestamps = false;

    protected $table = 'compras';

    protected $primaryKey = 'id_compra';

    protected $fillable = ['id_sucursal', 'id_almacen', 'id_proveedor', 'id_usuario', 'numero', 'fecha', 'estado', 'subtotal', 'impuesto', 'total', 'observacion'];

    protected $casts = ['fecha' => 'datetime', 'subtotal' => 'decimal:2', 'impuesto' => 'decimal:2', 'total' => 'decimal:2'];

    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class, 'id_sucursal', 'id_sucursal');
    }

    public function almacen(): BelongsTo
    {
        return $this->belongsTo(Almacen::class, 'id_almacen', 'id_almacen');
    }

    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class, 'id_proveedor', 'id_proveedor');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleCompra::class, 'id_compra', 'id_compra');
    }
}
