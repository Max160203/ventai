<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('producto');

        return [
            'id_categoria' => ['required', 'integer', 'exists:inventia.categorias,id_categoria'],
            'codigo' => ['required', 'string', 'max:30', Rule::unique('inventia.productos', 'codigo')->ignore($id, 'id_producto')],
            'nombre' => ['required', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string'],
            'unidad_medida' => ['required', 'string', 'max:20'],
            'precio_venta' => ['required', 'numeric', 'min:0'],
            'costo_referencial' => ['required', 'numeric', 'min:0'],
            'stock_minimo_general' => ['required', 'numeric', 'min:0'],
            'estado' => ['required', Rule::in(['ACTIVO', 'INACTIVO'])],
        ];
    }
}
