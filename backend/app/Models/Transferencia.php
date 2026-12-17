<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transferencia extends Model
{
    public $timestamps = false;

    protected $table = 'transferencias';

    protected $primaryKey = 'id_transferencia';

    protected $fillable = ['codigo', 'id_sucursal_origen', 'id_sucursal_destino', 'id_almacen_origen', 'id_almacen_destino', 'id_usuario_solicita', 'id_usuario_autoriza', 'fecha_solicitud', 'fecha_envio', 'fecha_recepcion', 'estado', 'observacion'];

    protected $casts = ['fecha_solicitud' => 'datetime', 'fecha_envio' => 'datetime', 'fecha_recepcion' => 'datetime'];

    public function detalle(): HasMany
    {
        return $this->hasMany(DetalleTransferencia::class, 'id_transferencia', 'id_transferencia');
    }

    public function sucursalOrigen(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class, 'id_sucursal_origen', 'id_sucursal');
    }

    public function sucursalDestino(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class, 'id_sucursal_destino', 'id_sucursal');
    }

    public function almacenOrigen(): BelongsTo
    {
        return $this->belongsTo(Almacen::class, 'id_almacen_origen', 'id_almacen');
    }

    public function almacenDestino(): BelongsTo
    {
        return $this->belongsTo(Almacen::class, 'id_almacen_destino', 'id_almacen');
    }

    public function solicitante(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario_solicita', 'id_usuario');
    }

    public function autorizador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario_autoriza', 'id_usuario');
    }
}
