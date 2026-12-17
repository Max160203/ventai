<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cliente extends Model
{
    public $timestamps = false;

    protected $table = 'clientes';

    protected $primaryKey = 'id_cliente';

    protected $fillable = ['nombre', 'documento', 'telefono', 'correo', 'direccion', 'estado'];

    protected $casts = ['estado' => 'boolean'];
}
