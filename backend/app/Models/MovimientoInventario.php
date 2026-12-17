<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MovimientoInventario extends Model
{
    public $timestamps = false;

    protected $table = 'movimientos_inventario';

    protected $primaryKey = 'id_movimiento';

    protected $fillable = ['id_producto', 'id_almacen', 'id_usuario', 'tipo', 'cantidad', 'costo_unitario', 'referencia_tipo', 'referencia_id', 'motivo', 'fecha'];

    protected $casts = ['cantidad' => 'decimal:3', 'costo_unitario' => 'decimal:2', 'fecha' => 'datetime'];

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'id_producto', 'id_producto');
    }

    public function almacen(): BelongsTo
    {
        return $this->belongsTo(Almacen::class, 'id_almacen', 'id_almacen');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }
}
