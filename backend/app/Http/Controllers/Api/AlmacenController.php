<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AlmacenRequest;
use App\Http\Resources\AlmacenResource;
use App\Models\Almacen;
use App\Models\Usuario;
use App\Services\SucursalScopeService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AlmacenController extends Controller
{
    public function __construct(private readonly SucursalScopeService $sucursales) {}

    public function index(): AnonymousResourceCollection
    {
        $usuario = $this->usuarioAutenticado();
        $idSucursal = $this->sucursales->resolver(
            $usuario,
            request()->filled('id_sucursal') ? request()->integer('id_sucursal') : null,
            true,
        );
        $query = Almacen::query()
            ->when($idSucursal !== null, fn ($consulta) => $consulta->where('id_sucursal', $idSucursal));

        if (request()->filled('buscar')) {
            $buscar = request()->string('buscar')->toString();
            $query->where(fn ($q) => $q->where('codigo', 'ilike', "%{$buscar}%")->orWhere('nombre', 'ilike', "%{$buscar}%"));
        }

        return AlmacenResource::collection($query->orderBy('nombre')->paginate(request()->integer('por_pagina', 15)));
    }

    public function store(AlmacenRequest $request): AlmacenResource
    {
        $usuario = $this->usuarioAutenticado();
        $this->autorizarGestionAlmacenes($usuario);
        $datos = $request->validated();
        $this->sucursales->resolver($usuario, (int) $datos['id_sucursal'], false);

        return new AlmacenResource(Almacen::query()->create($datos));
    }

    public function show(Almacen $almacen): AlmacenResource
    {
        $this->sucursales->validarRegistro(
            $this->usuarioAutenticado(),
            (int) $almacen->id_sucursal,
            true,
        );

        return new AlmacenResource($almacen);
    }

    public function update(AlmacenRequest $request, Almacen $almacen): AlmacenResource
    {
        $usuario = $this->usuarioAutenticado();
        $this->autorizarGestionAlmacenes($usuario);
        $this->sucursales->validarRegistro($usuario, (int) $almacen->id_sucursal, false);
        $datos = $request->validated();
        $this->sucursales->resolver($usuario, (int) $datos['id_sucursal'], false);

        $almacen->update($datos);

        return new AlmacenResource($almacen->refresh());
    }

    public function destroy(Almacen $almacen): AlmacenResource
    {
        $usuario = $this->usuarioAutenticado();
        $this->autorizarGestionAlmacenes($usuario);
        $this->sucursales->validarRegistro($usuario, (int) $almacen->id_sucursal, false);
        $almacen->update(['estado' => 'INACTIVO']);

        return new AlmacenResource($almacen->refresh());
    }

    private function autorizarGestionAlmacenes(Usuario $usuario): void
    {
        abort_unless(
            in_array($usuario->rol?->nombre, ['ADMIN_GENERAL', 'Administrador', 'ADMIN_SUCURSAL', 'ALMACEN'], true),
            403,
        );
    }

    private function usuarioAutenticado(): Usuario
    {
        return auth('api')->user();
    }
}
