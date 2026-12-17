<?php

namespace App\Enums;

enum EstadoComprobante: string
{
    case EMITIDO = 'EMITIDO';
    case ANULADO = 'ANULADO';
}
