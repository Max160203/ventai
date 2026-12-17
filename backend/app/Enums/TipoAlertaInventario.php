<?php

namespace App\Enums;

enum TipoAlertaInventario: string
{
    case STOCK_MINIMO = 'STOCK_MINIMO';
    case BAJA_ROTACION = 'BAJA_ROTACION';
}
