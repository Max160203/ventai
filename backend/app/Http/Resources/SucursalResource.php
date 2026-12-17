<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SucursalResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_sucursal' => $this->id_sucursal,
            'codigo' => $this->codigo,
            'nombre' => $this->nombre,
            'direccion' => $this->direccion,
            'telefono' => $this->telefono,
            'tipo' => $this->tipo,
            'es_principal' => $this->es_principal,
            'estado' => $this->estado,
            'creado_en' => $this->creado_en,
        ];
    }
}
