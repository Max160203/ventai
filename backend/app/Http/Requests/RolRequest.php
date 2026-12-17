<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RolRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('rol');

        return [
            'nombre' => ['required', 'string', Rule::in(['ADMIN_GENERAL', 'ADMIN_SUCURSAL', 'ALMACEN', 'GERENTE', 'VENDEDOR']), Rule::unique('inventia.roles', 'nombre')->ignore($id, 'id_rol')],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'estado' => ['required', 'boolean'],
            'permisos' => ['sometimes', 'array'],
            'permisos.*' => ['integer', 'exists:inventia.permisos,id_permiso'],
        ];
    }
}
