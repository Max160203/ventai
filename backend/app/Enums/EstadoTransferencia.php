<?php

namespace App\Enums;

enum EstadoTransferencia: string
{
    case SOLICITADA = 'SOLICITADA';
    case AUTORIZADA = 'AUTORIZADA';
    case ENVIADA = 'ENVIADA';
    case RECIBIDA = 'RECIBIDA';
    case RECHAZADA = 'RECHAZADA';
    case CANCELADA = 'CANCELADA';
}
