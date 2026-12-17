<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetalleTransferencia extends Model
{
    public $timestamps = false;

    protected $table = 'detalle_transferencias';

    protected $primaryKey = 'id_detalle_transferencia';

    protected $fillable = ['id_transferencia', 'id_producto', 'cantidad_solicitada', 'cantidad_enviada', 'cantidad_recibida', 'observacion'];

    protected $casts = ['cantidad_solicitada' => 'decimal:3', 'cantidad_enviada' => 'decimal:3', 'cantidad_recibida' => 'decimal:3'];

    public function transferencia(): BelongsTo
    {
        return $this->belongsTo(Transferencia::class, 'id_transferencia', 'id_transferencia');
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'id_producto', 'id_producto');
    }
}
