<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Producto extends Model
{
    public $timestamps = false;

    protected $table = 'productos';

    protected $primaryKey = 'id_producto';

    protected $fillable = ['id_categoria', 'codigo', 'nombre', 'descripcion', 'unidad_medida', 'precio_venta', 'costo_referencial', 'stock_minimo_general', 'estado', 'creado_en'];

    protected $casts = ['precio_venta' => 'decimal:2', 'costo_referencial' => 'decimal:2', 'stock_minimo_general' => 'decimal:3', 'creado_en' => 'datetime'];

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'id_categoria', 'id_categoria');
    }

    public function existencias(): HasMany
    {
        return $this->hasMany(InventarioExistencia::class, 'id_producto', 'id_producto');
    }
}
