<?php

namespace App\Http\Requests;

use App\Enums\TipoAjusteInventario;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AjusteInventarioRequest extends FormRequest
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
            'id_producto' => ['required', 'integer', 'exists:inventia.productos,id_producto'],
            'tipo' => ['required', Rule::enum(TipoAjusteInventario::class)],
            'cantidad' => ['required', 'numeric', 'decimal:0,3', 'gt:0'],
            'motivo' => ['required', 'string', 'min:3', 'max:1000'],
        ];
    }
}
