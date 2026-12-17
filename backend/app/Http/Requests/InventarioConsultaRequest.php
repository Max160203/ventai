<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class InventarioConsultaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_sucursal' => ['nullable', 'integer', 'exists:inventia.sucursales,id_sucursal'],
            'id_almacen' => ['nullable', 'integer', 'exists:inventia.almacenes,id_almacen'],
            'id_producto' => ['nullable', 'integer', 'exists:inventia.productos,id_producto'],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
            'por_pagina' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
