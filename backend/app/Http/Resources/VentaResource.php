<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VentaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_venta' => $this->id_venta,
            'id_sucursal' => $this->id_sucursal,
            'id_almacen' => $this->id_almacen,
            'id_cliente' => $this->id_cliente,
            'id_usuario' => $this->id_usuario,
            'numero' => $this->numero,
            'fecha' => $this->fecha,
            'estado' => $this->estado,
            'subtotal' => $this->subtotal,
            'descuento' => $this->descuento,
            'impuesto' => $this->impuesto,
            'total' => $this->total,
            'metodo_pago' => $this->metodo_pago,
            'cliente' => $this->whenLoaded('cliente', fn () => $this->cliente?->nombre),
            'detalles' => $this->whenLoaded('detalles', fn () => $this->detalles->map(fn ($detalle) => [
                'id_producto' => $detalle->id_producto,
                'codigo' => $detalle->producto?->codigo,
                'producto' => $detalle->producto?->nombre,
                'cantidad' => $detalle->cantidad,
                'precio_unitario' => $detalle->precio_unitario,
                'descuento' => $detalle->descuento,
                'subtotal' => $detalle->subtotal,
            ])),
        ];
    }
}
