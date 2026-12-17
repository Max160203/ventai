<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductoRequest;
use App\Http\Resources\ProductoResource;
use App\Models\Producto;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductoController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $query = Producto::query()->with('categoria');

        if (request()->filled('buscar')) {
            $buscar = request()->string('buscar')->toString();
            $query->where(fn ($q) => $q->where('codigo', 'ilike', "%{$buscar}%")->orWhere('nombre', 'ilike', "%{$buscar}%")->orWhere('descripcion', 'ilike', "%{$buscar}%"));
        }

        return ProductoResource::collection($query->orderBy('nombre')->paginate(request()->integer('por_pagina', 15)));
    }

    public function store(ProductoRequest $request): ProductoResource
    {
        return new ProductoResource(Producto::query()->create($request->validated())->load('categoria'));
    }

    public function show(Producto $producto): ProductoResource
    {
        return new ProductoResource($producto->load('categoria'));
    }

    public function update(ProductoRequest $request, Producto $producto): ProductoResource
    {
        $producto->update($request->validated());

        return new ProductoResource($producto->refresh()->load('categoria'));
    }

    public function destroy(Producto $producto): ProductoResource
    {
        $producto->update(['estado' => 'INACTIVO']);

        return new ProductoResource($producto->refresh()->load('categoria'));
    }
}
