<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MovimientoInventarioResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_movimiento' => $this->id_movimiento,
            'id_sucursal' => $this->almacen->id_sucursal,
            'id_almacen' => $this->id_almacen,
            'almacen' => $this->almacen->nombre,
            'id_producto' => $this->id_producto,
            'codigo_producto' => $this->producto->codigo,
            'producto' => $this->producto->nombre,
            'id_usuario' => $this->id_usuario,
            'tipo' => $this->tipo,
            'cantidad' => $this->cantidad,
            'costo_unitario' => $this->costo_unitario,
            'motivo' => $this->motivo,
            'fecha' => $this->fecha,
        ];
    }
}
