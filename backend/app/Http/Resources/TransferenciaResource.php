<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransferenciaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_transferencia' => $this->id_transferencia,
            'codigo' => $this->codigo,
            'id_sucursal_origen' => $this->id_sucursal_origen,
            'sucursal_origen' => $this->whenLoaded('sucursalOrigen', fn () => $this->sucursalOrigen?->nombre),
            'id_sucursal_destino' => $this->id_sucursal_destino,
            'sucursal_destino' => $this->whenLoaded('sucursalDestino', fn () => $this->sucursalDestino?->nombre),
            'id_almacen_origen' => $this->id_almacen_origen,
            'almacen_origen' => $this->whenLoaded('almacenOrigen', fn () => $this->almacenOrigen?->nombre),
            'id_almacen_destino' => $this->id_almacen_destino,
            'almacen_destino' => $this->whenLoaded('almacenDestino', fn () => $this->almacenDestino?->nombre),
            'id_usuario_solicita' => $this->id_usuario_solicita,
            'solicitante' => $this->whenLoaded('solicitante', fn () => $this->solicitante
                ? trim($this->solicitante->nombres.' '.$this->solicitante->apellidos)
                : null),
            'id_usuario_autoriza' => $this->id_usuario_autoriza,
            'autorizador' => $this->whenLoaded('autorizador', fn () => $this->autorizador
                ? trim($this->autorizador->nombres.' '.$this->autorizador->apellidos)
                : null),
            'fecha_solicitud' => $this->fecha_solicitud,
            'fecha_envio' => $this->fecha_envio,
            'fecha_recepcion' => $this->fecha_recepcion,
            'estado' => $this->estado,
            'observacion' => $this->observacion,
            'detalles' => $this->whenLoaded('detalle', fn () => $this->detalle->map(fn ($detalle) => [
                'id_detalle_transferencia' => $detalle->id_detalle_transferencia,
                'id_producto' => $detalle->id_producto,
                'codigo_producto' => $detalle->producto?->codigo,
                'producto' => $detalle->producto?->nombre,
                'unidad_medida' => $detalle->producto?->unidad_medida,
                'cantidad_solicitada' => $detalle->cantidad_solicitada,
                'cantidad_enviada' => $detalle->cantidad_enviada,
                'cantidad_recibida' => $detalle->cantidad_recibida,
                'observacion' => $detalle->observacion,
            ])),
        ];
    }
}
