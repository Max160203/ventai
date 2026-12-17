<?php

namespace App\Enums;

enum EstadoAlertaInventario: string
{
    case PENDIENTE = 'PENDIENTE';
    case ATENDIDA = 'ATENDIDA';
}
