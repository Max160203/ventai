<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MensajeIa extends Model
{
    public $timestamps = false;

    protected $table = 'mensajes_ia';

    protected $primaryKey = 'id_mensaje';

    protected $fillable = ['id_conversacion', 'emisor', 'contenido', 'fecha', 'fuentes_consultadas'];

    protected $casts = ['fecha' => 'datetime'];

    public function conversacion(): BelongsTo
    {
        return $this->belongsTo(ConversacionIa::class, 'id_conversacion', 'id_conversacion');
    }
}
