<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UsuarioAuthResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_usuario' => $this->id_usuario,
            'nombres' => $this->nombres,
            'apellidos' => $this->apellidos,
            'usuario' => $this->usuario,
            'correo' => $this->correo,
            'estado' => $this->estado,
            'id_sucursal' => $this->id_sucursal,
            'rol' => $this->rol?->nombre,
            'permisos' => $this->rol?->permisos->pluck('codigo')->values(),
        ];
    }
}
