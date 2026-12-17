<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Comprobante extends Model
{
    public $timestamps = false;

    protected $table = 'comprobantes';

    protected $primaryKey = 'id_comprobante';

    protected $fillable = ['tipo', 'id_venta', 'id_compra', 'numero', 'fecha_emision', 'ruta_archivo', 'total', 'estado'];

    protected $casts = ['fecha_emision' => 'datetime', 'total' => 'decimal:2'];

    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class, 'id_venta', 'id_venta');
    }

    public function compra(): BelongsTo
    {
        return $this->belongsTo(Compra::class, 'id_compra', 'id_compra');
    }
}
