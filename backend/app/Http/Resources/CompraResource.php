<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompraResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_compra' => $this->id_compra,
            'id_sucursal' => $this->id_sucursal,
            'id_almacen' => $this->id_almacen,
            'id_proveedor' => $this->id_proveedor,
            'id_usuario' => $this->id_usuario,
            'numero' => $this->numero,
            'fecha' => $this->fecha,
            'estado' => $this->estado,
            'subtotal' => $this->subtotal,
            'impuesto' => $this->impuesto,
            'total' => $this->total,
            'observacion' => $this->observacion,
            'proveedor' => $this->whenLoaded('proveedor', fn () => $this->proveedor?->razon_social),
            'detalles' => $this->whenLoaded('detalles', fn () => $this->detalles->map(fn ($detalle) => [
                'id_producto' => $detalle->id_producto,
                'codigo' => $detalle->producto?->codigo,
                'producto' => $detalle->producto?->nombre,
                'cantidad' => $detalle->cantidad,
                'costo_unitario' => $detalle->costo_unitario,
                'subtotal' => $detalle->subtotal,
            ])),
        ];
    }
}
