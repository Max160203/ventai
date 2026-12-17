<?php

namespace App\Http\Requests;

use App\Enums\EstadoAlertaInventario;
use App\Enums\TipoAlertaInventario;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AlertaConsultaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_sucursal' => ['nullable', 'integer', 'exists:inventia.sucursales,id_sucursal'],
            'tipo' => ['nullable', Rule::enum(TipoAlertaInventario::class)],
            'estado' => ['nullable', Rule::enum(EstadoAlertaInventario::class)],
            'por_pagina' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
