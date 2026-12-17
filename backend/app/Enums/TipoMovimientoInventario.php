<?php

namespace App\Enums;

enum TipoMovimientoInventario: string
{
    case ENTRADA_COMPRA = 'ENTRADA_COMPRA';
    case SALIDA_VENTA = 'SALIDA_VENTA';
    case AJUSTE_ENTRADA = 'AJUSTE_ENTRADA';
    case AJUSTE_SALIDA = 'AJUSTE_SALIDA';
    case SALIDA_TRANSFERENCIA = 'SALIDA_TRANSFERENCIA';
    case ENTRADA_TRANSFERENCIA = 'ENTRADA_TRANSFERENCIA';
    case ANULACION_VENTA = 'ANULACION_VENTA';
    case ANULACION_COMPRA = 'ANULACION_COMPRA';

    public function esEntrada(): bool
    {
        return in_array($this, [
            self::ENTRADA_COMPRA,
            self::AJUSTE_ENTRADA,
            self::ENTRADA_TRANSFERENCIA,
            self::ANULACION_VENTA,
        ], true);
    }
}
