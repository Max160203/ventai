<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ConversacionIa extends Model
{
    public $timestamps = false;

    protected $table = 'conversaciones_ia';

    protected $primaryKey = 'id_conversacion';

    protected $fillable = ['id_usuario', 'fecha_inicio', 'estado'];

    protected $casts = ['fecha_inicio' => 'datetime'];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }

    public function mensajes(): HasMany
    {
        return $this->hasMany(MensajeIa::class, 'id_conversacion', 'id_conversacion');
    }
}
