<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProveedorRequest;
use App\Http\Resources\ProveedorResource;
use App\Models\Proveedor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProveedorController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $proveedores = Proveedor::query()
            ->when($request->filled('buscar'), function ($consulta) use ($request): void {
                $buscar = $request->string('buscar')->toString();
                $consulta->where(function ($consulta) use ($buscar): void {
                    $consulta->where('razon_social', 'ilike', "%{$buscar}%")
                        ->orWhere('nit_documento', 'ilike', "%{$buscar}%");
                });
            })
            ->when($request->has('estado'), fn ($consulta) => $consulta->where('estado', $request->boolean('estado')))
            ->orderBy('razon_social')
            ->paginate(min(max($request->integer('por_pagina', 20), 1), 100))
            ->withQueryString();

        return ProveedorResource::collection($proveedores);
    }

    public function store(ProveedorRequest $request): ProveedorResource
    {
        return new ProveedorResource(Proveedor::query()->create($request->validated()));
    }

    public function show(Proveedor $proveedor): ProveedorResource
    {
        return new ProveedorResource($proveedor);
    }

    public function update(ProveedorRequest $request, Proveedor $proveedor): ProveedorResource
    {
        $proveedor->fill($request->validated());
        $proveedor->save();

        return new ProveedorResource($proveedor->refresh());
    }

    public function destroy(Proveedor $proveedor): ProveedorResource
    {
        $proveedor->estado = false;
        $proveedor->save();

        return new ProveedorResource($proveedor->refresh());
    }
}
