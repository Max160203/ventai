<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Venta extends Model
{
    public $timestamps = false;

    protected $table = 'ventas';

    protected $primaryKey = 'id_venta';

    protected $fillable = ['id_sucursal', 'id_almacen', 'id_cliente', 'id_usuario', 'numero', 'fecha', 'estado', 'subtotal', 'descuento', 'impuesto', 'total', 'metodo_pago'];

    protected $casts = ['fecha' => 'datetime', 'subtotal' => 'decimal:2', 'descuento' => 'decimal:2', 'impuesto' => 'decimal:2', 'total' => 'decimal:2'];

    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class, 'id_sucursal', 'id_sucursal');
    }

    public function almacen(): BelongsTo
    {
        return $this->belongsTo(Almacen::class, 'id_almacen', 'id_almacen');
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'id_cliente', 'id_cliente');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleVenta::class, 'id_venta', 'id_venta');
    }
}
