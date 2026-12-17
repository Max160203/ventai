<?php

namespace App\Http\Requests;

use App\Enums\EstadoTransferencia;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransferenciaConsultaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_sucursal' => ['nullable', 'integer', 'exists:inventia.sucursales,id_sucursal'],
            'estado' => ['nullable', Rule::enum(EstadoTransferencia::class)],
            'buscar' => ['nullable', 'string', 'max:100'],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
            'por_pagina' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
