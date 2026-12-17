<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AlertaInventario extends Model
{
    public $timestamps = false;

    protected $table = 'alertas_inventario';

    protected $primaryKey = 'id_alerta';

    protected $fillable = ['id_sucursal', 'id_almacen', 'id_producto', 'tipo', 'cantidad_actual', 'stock_minimo', 'fecha', 'estado'];

    protected $casts = ['cantidad_actual' => 'decimal:3', 'stock_minimo' => 'decimal:3', 'fecha' => 'datetime'];

    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class, 'id_sucursal', 'id_sucursal');
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'id_producto', 'id_producto');
    }

    public function almacen(): BelongsTo
    {
        return $this->belongsTo(Almacen::class, 'id_almacen', 'id_almacen');
    }
}
