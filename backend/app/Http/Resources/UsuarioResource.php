<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UsuarioResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_usuario' => $this->id_usuario,
            'id_rol' => $this->id_rol,
            'id_sucursal' => $this->id_sucursal,
            'nombres' => $this->nombres,
            'apellidos' => $this->apellidos,
            'usuario' => $this->usuario,
            'correo' => $this->correo,
            'estado' => $this->estado,
            'ultimo_acceso' => $this->ultimo_acceso,
            'rol' => $this->whenLoaded('rol', fn () => $this->rol?->nombre),
            'sucursal' => $this->whenLoaded('sucursal', fn () => $this->sucursal?->nombre),
        ];
    }
}
