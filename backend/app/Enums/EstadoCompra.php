<?php

namespace App\Enums;

enum EstadoCompra: string
{
    case REGISTRADA = 'REGISTRADA';
    case RECIBIDA = 'RECIBIDA';
    case ANULADA = 'ANULADA';
}
