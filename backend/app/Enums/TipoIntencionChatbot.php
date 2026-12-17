<?php

namespace App\Enums;

enum TipoIntencionChatbot: string
{
    case STOCK_PRODUCTO = 'stock_producto';
    case DISPONIBILIDAD_SUCURSAL = 'disponibilidad_sucursal';
    case PRODUCTOS_BAJO_MINIMO = 'productos_bajo_minimo';
    case NO_RECONOCIDA = 'no_reconocida';
}
