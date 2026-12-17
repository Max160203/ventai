<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SucursalRequest;
use App\Http\Resources\SucursalResource;
use App\Models\Sucursal;
use App\Services\SucursalCatalogoService;
use App\Services\SucursalScopeService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class SucursalController extends Controller
{
    public function __construct(
        private readonly SucursalCatalogoService $service,
        private readonly SucursalScopeService $sucursales,
    ) {}

    public function index(): AnonymousResourceCollection
    {
        $usuario = auth('api')->user();
        $idSucursal = $this->sucursales->resolver(
            $usuario,
            request()->filled('id_sucursal') ? request()->integer('id_sucursal') : null,
            true,
        );
        $query = Sucursal::query()
            ->when($idSucursal !== null, fn ($consulta) => $consulta->whereKey($idSucursal));

        if (request()->filled('buscar')) {
            $buscar = request()->string('buscar')->toString();
            $query->where(fn ($q) => $q->where('codigo', 'ilike', "%{$buscar}%")->orWhere('nombre', 'ilike', "%{$buscar}%"));
        }

        return SucursalResource::collection($query->orderBy('nombre')->paginate(request()->integer('por_pagina', 15)));
    }

    public function store(SucursalRequest $request): SucursalResource
    {
        $this->autorizarAdministradorGeneral();

        try {
            return new SucursalResource($this->service->crear($request->validated()));
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['estado' => $exception->getMessage()]);
        }
    }

    public function show(Sucursal $sucursal): SucursalResource
    {
        $this->sucursales->validarRegistro(auth('api')->user(), (int) $sucursal->id_sucursal, true);

        return new SucursalResource($sucursal);
    }

    public function update(SucursalRequest $request, Sucursal $sucursal): SucursalResource
    {
        $usuario = auth('api')->user();
        $datos = $request->validated();
        abort_unless(
            in_array($usuario->rol?->nombre, ['ADMIN_GENERAL', 'Administrador', 'ADMIN_SUCURSAL'], true),
            403,
        );
        $this->sucursales->validarRegistro($usuario, (int) $sucursal->id_sucursal, false);

        if ($usuario->rol?->nombre === 'ADMIN_SUCURSAL'
            && ((bool) $datos['es_principal'] !== (bool) $sucursal->es_principal
                || $datos['tipo'] !== $sucursal->tipo)) {
            abort(403, 'Solo ADMIN_GENERAL puede cambiar el tipo o la condición de sucursal principal.');
        }

        if ($usuario->rol?->nombre === 'ADMIN_SUCURSAL'
            && $datos['estado'] === 'INACTIVA'
            && $sucursal->estado !== 'INACTIVA') {
            abort(403, 'Solo ADMIN_GENERAL puede desactivar sucursales.');
        }

        try {
            return new SucursalResource($this->service->actualizar($sucursal, $datos));
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['estado' => $exception->getMessage()]);
        }
    }

    public function destroy(Sucursal $sucursal): SucursalResource
    {
        $this->autorizarAdministradorGeneral();
        $this->sucursales->validarRegistro(auth('api')->user(), (int) $sucursal->id_sucursal, false);
        $sucursal->update(['estado' => 'INACTIVA']);

        return new SucursalResource($sucursal->refresh());
    }

    private function autorizarAdministradorGeneral(): void
    {
        abort_unless(
            in_array(auth('api')->user()?->rol?->nombre, ['ADMIN_GENERAL', 'Administrador'], true),
            403,
            'Solo ADMIN_GENERAL puede crear o desactivar sucursales.',
        );
    }
}
