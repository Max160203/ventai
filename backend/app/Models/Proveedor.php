<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Proveedor extends Model
{
    public $timestamps = false;

    protected $table = 'proveedores';

    protected $primaryKey = 'id_proveedor';

    protected $fillable = ['razon_social', 'nit_documento', 'contacto', 'telefono', 'correo', 'direccion', 'estado'];

    protected $casts = ['estado' => 'boolean'];
}
