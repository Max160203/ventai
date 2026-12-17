<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Almacen extends Model
{
    public $timestamps = false;

    protected $table = 'almacenes';

    protected $primaryKey = 'id_almacen';

    protected $fillable = ['id_sucursal', 'codigo', 'nombre', 'descripcion', 'estado'];

    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class, 'id_sucursal', 'id_sucursal');
    }

    public function existencias(): HasMany
    {
        return $this->hasMany(InventarioExistencia::class, 'id_almacen', 'id_almacen');
    }
}
