<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sucursal extends Model
{
    public $timestamps = false;

    protected $table = 'sucursales';

    protected $primaryKey = 'id_sucursal';

    protected $fillable = ['codigo', 'nombre', 'direccion', 'telefono', 'tipo', 'es_principal', 'estado', 'creado_en'];

    protected $casts = ['es_principal' => 'boolean', 'creado_en' => 'datetime'];

    public function almacenes(): HasMany
    {
        return $this->hasMany(Almacen::class, 'id_sucursal', 'id_sucursal');
    }

    public function usuarios(): HasMany
    {
        return $this->hasMany(Usuario::class, 'id_sucursal', 'id_sucursal');
    }
}
