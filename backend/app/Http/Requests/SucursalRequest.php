<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SucursalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('sucursal');

        return [
            'codigo' => ['required', 'string', 'max:30', Rule::unique('inventia.sucursales', 'codigo')->ignore($id, 'id_sucursal')],
            'nombre' => ['required', 'string', 'max:150'],
            'direccion' => ['nullable', 'string', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'tipo' => ['required', Rule::in(['PRINCIPAL', 'SECUNDARIA'])],
            'es_principal' => ['required', 'boolean'],
            'estado' => ['required', Rule::in(['ACTIVA', 'INACTIVA'])],
        ];
    }
}
