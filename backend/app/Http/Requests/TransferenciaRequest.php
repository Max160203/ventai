<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TransferenciaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_sucursal_origen' => ['required', 'integer', 'exists:inventia.sucursales,id_sucursal', 'different:id_sucursal_destino'],
            'id_sucursal_destino' => ['required', 'integer', 'exists:inventia.sucursales,id_sucursal'],
            'id_almacen_origen' => ['required', 'integer', 'exists:inventia.almacenes,id_almacen', 'different:id_almacen_destino'],
            'id_almacen_destino' => ['required', 'integer', 'exists:inventia.almacenes,id_almacen'],
            'observacion' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_producto' => ['required', 'integer', 'distinct', 'exists:inventia.productos,id_producto'],
            'items.*.cantidad_solicitada' => ['required', 'numeric', 'decimal:0,3', 'gt:0'],
        ];
    }
}
