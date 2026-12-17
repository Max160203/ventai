<?php

namespace App\Enums;

enum TipoAjusteInventario: string
{
    case ENTRADA = 'AJUSTE_ENTRADA';
    case SALIDA = 'AJUSTE_SALIDA';
}
