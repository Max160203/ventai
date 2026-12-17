<?php

namespace App\Http\Requests;

use App\Enums\EstadoCompra;
use App\Enums\EstadoVenta;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ComercialConsultaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_sucursal' => ['nullable', 'integer', 'exists:inventia.sucursales,id_sucursal'],
            'buscar' => ['nullable', 'string', 'max:150'],
            'estado' => ['nullable', Rule::in([
                EstadoVenta::CONFIRMADA->value,
                EstadoVenta::ANULADA->value,
                EstadoCompra::REGISTRADA->value,
                EstadoCompra::RECIBIDA->value,
                EstadoCompra::ANULADA->value,
            ])],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
            'por_pagina' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
