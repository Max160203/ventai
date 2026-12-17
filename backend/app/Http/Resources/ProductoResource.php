<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_producto' => $this->id_producto,
            'id_categoria' => $this->id_categoria,
            'codigo' => $this->codigo,
            'nombre' => $this->nombre,
            'descripcion' => $this->descripcion,
            'unidad_medida' => $this->unidad_medida,
            'precio_venta' => $this->precio_venta,
            'costo_referencial' => $this->costo_referencial,
            'stock_minimo_general' => $this->stock_minimo_general,
            'estado' => $this->estado,
            'categoria' => $this->whenLoaded('categoria', fn () => $this->categoria?->nombre),
        ];
    }
}
