<?php

namespace App\Http\Requests;

use App\Enums\EstadoTransferencia;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReporteConsultaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_sucursal' => ['nullable', 'integer', 'exists:inventia.sucursales,id_sucursal'],
            'id_usuario' => ['nullable', 'integer', 'exists:inventia.usuarios,id_usuario'],
            'estado' => ['nullable', 'string', Rule::in(array_map(
                fn (EstadoTransferencia $estado) => $estado->value,
                EstadoTransferencia::cases(),
            ))],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
            'por_pagina' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
