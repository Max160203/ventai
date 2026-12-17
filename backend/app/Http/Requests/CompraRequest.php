<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CompraRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_sucursal' => ['sometimes', 'integer', 'exists:inventia.sucursales,id_sucursal'],
            'id_almacen' => ['required', 'integer', 'exists:inventia.almacenes,id_almacen'],
            'id_proveedor' => ['required', 'integer', 'exists:inventia.proveedores,id_proveedor'],
            'observacion' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_producto' => ['required', 'integer', 'distinct', 'exists:inventia.productos,id_producto'],
            'items.*.cantidad' => ['required', 'numeric', 'decimal:0,3', 'gt:0'],
            'items.*.costo_unitario' => ['required', 'numeric', 'decimal:0,2', 'gte:0'],
        ];
    }
}
