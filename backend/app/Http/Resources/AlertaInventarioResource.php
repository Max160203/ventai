<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AlertaInventarioResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_alerta' => $this->id_alerta,
            'id_sucursal' => $this->id_sucursal,
            'sucursal' => $this->whenLoaded('sucursal', fn () => $this->sucursal?->nombre),
            'id_almacen' => $this->id_almacen,
            'almacen' => $this->whenLoaded('almacen', fn () => $this->almacen?->nombre),
            'id_producto' => $this->id_producto,
            'codigo_producto' => $this->whenLoaded('producto', fn () => $this->producto?->codigo),
            'producto' => $this->whenLoaded('producto', fn () => $this->producto?->nombre),
            'cantidad_actual' => $this->cantidad_actual,
            'stock_minimo' => $this->stock_minimo,
            'tipo' => $this->tipo,
            'fecha' => $this->fecha,
            'estado' => $this->estado,
        ];
    }
}
