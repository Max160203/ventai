<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ClienteRequest;
use App\Http\Resources\ClienteResource;
use App\Models\Cliente;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ClienteController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $clientes = Cliente::query()
            ->when($request->filled('buscar'), function ($consulta) use ($request): void {
                $buscar = $request->string('buscar')->toString();
                $consulta->where(function ($consulta) use ($buscar): void {
                    $consulta->where('nombre', 'ilike', "%{$buscar}%")
                        ->orWhere('documento', 'ilike', "%{$buscar}%");
                });
            })
            ->when($request->has('estado'), fn ($consulta) => $consulta->where('estado', $request->boolean('estado')))
            ->orderBy('nombre')
            ->paginate(min(max($request->integer('por_pagina', 20), 1), 100))
            ->withQueryString();

        return ClienteResource::collection($clientes);
    }

    public function store(ClienteRequest $request): ClienteResource
    {
        return new ClienteResource(Cliente::query()->create($request->validated()));
    }

    public function show(Cliente $cliente): ClienteResource
    {
        return new ClienteResource($cliente);
    }

    public function update(ClienteRequest $request, Cliente $cliente): ClienteResource
    {
        $cliente->fill($request->validated());
        $cliente->save();

        return new ClienteResource($cliente->refresh());
    }

    public function destroy(Cliente $cliente): ClienteResource
    {
        $cliente->estado = false;
        $cliente->save();

        return new ClienteResource($cliente->refresh());
    }
}
