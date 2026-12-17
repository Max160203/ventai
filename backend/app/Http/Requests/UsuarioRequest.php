<?php

namespace App\Http\Requests;

use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = auth('api')->user();

        if (! $actor) {
            return false;
        }

        if (in_array($actor->rol?->nombre, ['ADMIN_GENERAL', 'Administrador'], true)) {
            return true;
        }

        if ($actor->rol?->nombre !== 'ADMIN_SUCURSAL' || $actor->id_sucursal === null) {
            return false;
        }

        $usuario = $this->route('usuario');

        if ($usuario instanceof Usuario) {
            return (int) $usuario->id_sucursal === (int) $actor->id_sucursal;
        }

        return true;
    }

    protected function prepareForValidation(): void
    {
        $actor = auth('api')->user();

        if ($actor?->rol?->nombre !== 'ADMIN_SUCURSAL' || $this->exists('id_sucursal')) {
            return;
        }

        $usuario = $this->route('usuario');
        $idSucursal = $usuario instanceof Usuario ? $usuario->id_sucursal : $actor->id_sucursal;

        if ($idSucursal !== null) {
            $this->merge(['id_sucursal' => (int) $idSucursal]);
        }
    }

    public function rules(): array
    {
        $id = $this->route('usuario');
        $actor = auth('api')->user();
        $esAdministradorGeneral = in_array($actor?->rol?->nombre, ['ADMIN_GENERAL', 'Administrador'], true);
        $reglasSucursal = $esAdministradorGeneral
            ? ['nullable', 'integer', Rule::exists('inventia.sucursales', 'id_sucursal')]
            : [
                'required',
                'integer',
                Rule::in([(int) $actor?->id_sucursal]),
                Rule::exists('inventia.sucursales', 'id_sucursal'),
            ];

        return [
            'id_rol' => ['required', 'integer', 'exists:inventia.roles,id_rol'],
            'id_sucursal' => $reglasSucursal,
            'nombres' => ['required', 'string', 'max:100'],
            'apellidos' => ['required', 'string', 'max:100'],
            'usuario' => ['required', 'string', 'max:100', Rule::unique('inventia.usuarios', 'usuario')->ignore($id, 'id_usuario')],
            'correo' => ['required', 'email', 'max:150', Rule::unique('inventia.usuarios', 'correo')->ignore($id, 'id_usuario')],
            'password' => [$id ? 'nullable' : 'required', 'string', 'min:12'],
            'estado' => ['required', Rule::in(['ACTIVO', 'INACTIVO'])],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $rolAsignado = Rol::query()->find($this->input('id_rol'));

                if (! $rolAsignado) {
                    return;
                }

                $esRolGlobal = in_array($rolAsignado->nombre, ['ADMIN_GENERAL', 'Administrador'], true);
                $actor = auth('api')->user();

                if ($actor?->rol?->nombre === 'ADMIN_SUCURSAL' && $esRolGlobal) {
                    $validator->errors()->add('id_rol', 'ADMIN_SUCURSAL no puede asignar ADMIN_GENERAL.');
                }

                if ($esRolGlobal && $this->input('id_sucursal') !== null) {
                    $validator->errors()->add('id_sucursal', 'ADMIN_GENERAL no debe tener una sucursal asignada.');
                } elseif (! $esRolGlobal && $this->input('id_sucursal') === null) {
                    $validator->errors()->add('id_sucursal', 'Los usuarios de sucursal deben tener una sucursal asignada.');
                }
            },
        ];
    }
}
