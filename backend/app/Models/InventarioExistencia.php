<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventarioExistencia extends Model
{
    public $timestamps = false;

    protected $table = 'inventario_existencias';

    protected $primaryKey = 'id_existencia';

    protected $fillable = ['id_producto', 'id_almacen', 'cantidad', 'stock_minimo', 'actualizado_en'];

    protected $casts = ['cantidad' => 'decimal:3', 'stock_minimo' => 'decimal:3', 'actualizado_en' => 'datetime'];

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'id_producto', 'id_producto');
    }

    public function almacen(): BelongsTo
    {
        return $this->belongsTo(Almacen::class, 'id_almacen', 'id_almacen');
    }
}
