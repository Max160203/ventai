<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BitacoraAuditoriaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_auditoria' => $this->id_auditoria,
            'id_usuario' => $this->id_usuario,
            'usuario' => $this->whenLoaded('usuario', fn () => $this->usuario
                ? trim($this->usuario->nombres.' '.$this->usuario->apellidos)
                : null),
            'id_sucursal' => $this->id_sucursal,
            'sucursal' => $this->whenLoaded('sucursal', fn () => $this->sucursal?->nombre),
            'tabla_afectada' => $this->tabla_afectada,
            'id_registro' => $this->id_registro,
            'accion' => $this->accion,
            'detalle' => $this->detalle,
            'fecha' => $this->fecha,
            'direccion_ip' => $this->direccion_ip,
        ];
    }
}
