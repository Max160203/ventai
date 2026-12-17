<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UsuarioRequest;
use App\Http\Resources\UsuarioResource;
use App\Models\Usuario;
use App\Services\SucursalScopeService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Hash;

class UsuarioController extends Controller
{
    public function __construct(private readonly SucursalScopeService $sucursales) {}

    public function index(): AnonymousResourceCollection
    {
        $actor = $this->usuarioAutenticado();
        $this->autorizarGestionUsuarios($actor);
        $idSucursal = $this->sucursales->resolver($actor, null, true);
        $query = Usuario::query()
            ->with(['rol', 'sucursal'])
            ->when($idSucursal !== null, fn ($consulta) => $consulta->where('id_sucursal', $idSucursal));

        if (request()->filled('buscar')) {
            $buscar = request()->string('buscar')->toString();
            $query->where(fn ($q) => $q->where('nombres', 'ilike', "%{$buscar}%")->orWhere('apellidos', 'ilike', "%{$buscar}%")->orWhere('usuario', 'ilike', "%{$buscar}%"));
        }

        return UsuarioResource::collection($query->orderBy('apellidos')->paginate(request()->integer('por_pagina', 15)));
    }

    public function store(UsuarioRequest $request): UsuarioResource
    {
        $this->autorizarGestionUsuarios($this->usuarioAutenticado());
        $datos = $request->validated();
        $datos['password_hash'] = Hash::make($datos['password']);
        unset($datos['password']);

        return new UsuarioResource(Usuario::query()->create($datos)->load(['rol', 'sucursal']));
    }

    public function show(Usuario $usuario): UsuarioResource
    {
        $this->validarUsuarioEnAlcance($usuario);

        return new UsuarioResource($usuario->load(['rol', 'sucursal']));
    }

    public function update(UsuarioRequest $request, Usuario $usuario): UsuarioResource
    {
        $this->validarUsuarioEnAlcance($usuario);
        $datos = $request->validated();

        if (! empty($datos['password'])) {
            $datos['password_hash'] = Hash::make($datos['password']);
        }

        unset($datos['password']);
        $usuario->update($datos);

        return new UsuarioResource($usuario->refresh()->load(['rol', 'sucursal']));
    }

    public function destroy(Usuario $usuario): UsuarioResource
    {
        $this->validarUsuarioEnAlcance($usuario);
        $usuario->update(['estado' => 'INACTIVO']);

        return new UsuarioResource($usuario->refresh()->load(['rol', 'sucursal']));
    }

    private function validarUsuarioEnAlcance(Usuario $usuario): void
    {
        $actor = $this->usuarioAutenticado();
        $this->autorizarGestionUsuarios($actor);

        if ($usuario->id_sucursal === null) {
            abort_unless(in_array($actor->rol?->nombre, ['ADMIN_GENERAL', 'Administrador'], true), 403);

            return;
        }

        $this->sucursales->validarRegistro($actor, (int) $usuario->id_sucursal, true);
    }

    private function autorizarGestionUsuarios(Usuario $usuario): void
    {
        abort_unless(
            in_array($usuario->rol?->nombre, ['ADMIN_GENERAL', 'Administrador', 'ADMIN_SUCURSAL'], true),
            403,
        );
    }

    private function usuarioAutenticado(): Usuario
    {
        return auth('api')->user();
    }
}
