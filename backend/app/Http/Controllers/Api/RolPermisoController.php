<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RolRequest;
use App\Models\Permiso;
use App\Models\Rol;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;

class RolPermisoController extends Controller
{
    public function roles(): AnonymousResourceCollection
    {
        $roles = Rol::query()->with('permisos')->orderBy('nombre')->paginate(request()->integer('por_pagina', 15));

        return JsonResource::collection($roles);
    }

    public function permisos(): AnonymousResourceCollection
    {
        $permisos = Permiso::query()->orderBy('codigo')->paginate(request()->integer('por_pagina', 15));

        return JsonResource::collection($permisos);
    }

    public function updateRol(RolRequest $request, Rol $rol): JsonResponse
    {
        $datos = $request->validated();
        $permisos = $datos['permisos'] ?? null;
        unset($datos['permisos']);

        $rol->update($datos);

        if ($permisos !== null) {
            $rol->permisos()->sync($permisos);
        }

        return response()->json([
            'id_rol' => $rol->id_rol,
            'nombre' => $rol->nombre,
            'descripcion' => $rol->descripcion,
            'estado' => $rol->estado,
            'permisos' => $rol->permisos()->pluck('codigo')->values(),
        ]);
    }
}
