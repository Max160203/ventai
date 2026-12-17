<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AlmacenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('almacen');

        return [
            'id_sucursal' => ['required', 'integer', 'exists:inventia.sucursales,id_sucursal'],
            'codigo' => ['required', 'string', 'max:30', Rule::unique('inventia.almacenes', 'codigo')->ignore($id, 'id_almacen')],
            'nombre' => ['required', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'estado' => ['required', Rule::in(['ACTIVO', 'INACTIVO'])],
        ];
    }
}
