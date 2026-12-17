<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PanelConsultaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_sucursal' => ['nullable', 'integer', 'exists:inventia.sucursales,id_sucursal'],
        ];
    }
}
