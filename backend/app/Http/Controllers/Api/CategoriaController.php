<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CategoriaRequest;
use App\Http\Resources\CategoriaResource;
use App\Models\Categoria;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CategoriaController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $query = Categoria::query();

        if (request()->filled('buscar')) {
            $buscar = request()->string('buscar')->toString();
            $query->where(fn ($q) => $q->where('nombre', 'ilike', "%{$buscar}%")->orWhere('descripcion', 'ilike', "%{$buscar}%"));
        }

        return CategoriaResource::collection($query->orderBy('nombre')->paginate(request()->integer('por_pagina', 15)));
    }

    public function store(CategoriaRequest $request): CategoriaResource
    {
        return new CategoriaResource(Categoria::query()->create($request->validated()));
    }

    public function show(Categoria $categoria): CategoriaResource
    {
        return new CategoriaResource($categoria);
    }

    public function update(CategoriaRequest $request, Categoria $categoria): CategoriaResource
    {
        $categoria->update($request->validated());

        return new CategoriaResource($categoria->refresh());
    }

    public function destroy(Categoria $categoria): CategoriaResource
    {
        $categoria->update(['estado' => false]);

        return new CategoriaResource($categoria->refresh());
    }
}
