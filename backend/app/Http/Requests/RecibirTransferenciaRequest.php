<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RecibirTransferenciaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'observacion' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_detalle_transferencia' => ['required', 'integer', 'distinct'],
            'items.*.cantidad_recibida' => ['required', 'numeric', 'decimal:0,3', 'gte:0'],
            'items.*.observacion' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
