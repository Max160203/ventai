<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BitacoraAuditoria extends Model
{
    public $timestamps = false;

    protected $table = 'bitacora_auditoria';

    protected $primaryKey = 'id_auditoria';

    protected $fillable = ['id_usuario', 'id_sucursal', 'tabla_afectada', 'id_registro', 'accion', 'detalle', 'fecha', 'direccion_ip'];

    protected $casts = ['fecha' => 'datetime'];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }

    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class, 'id_sucursal', 'id_sucursal');
    }
}
