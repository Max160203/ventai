<?php

namespace App\Support;

use DomainException;

class TransferenciaReglas
{
    public static function validarCantidadEnviada(string $solicitada, string $enviada): string
    {
        $cantidadSolicitada = DecimalMoney::normalizarCantidad($solicitada);
        $cantidadEnviada = DecimalMoney::normalizarCantidad($enviada);

        if (bccomp($cantidadEnviada, $cantidadSolicitada, 3) > 0) {
            throw new DomainException('La cantidad enviada no puede superar la cantidad solicitada.');
        }

        return $cantidadEnviada;
    }

    public static function validarCantidadRecibida(
        string $enviada,
        string $recibida,
        ?string $observacion,
    ): string {
        $cantidadEnviada = DecimalMoney::normalizarCantidad($enviada);
        $cantidadRecibida = DecimalMoney::normalizarCantidad($recibida);

        if (bccomp($cantidadEnviada, $cantidadRecibida, 3) !== 0 && trim((string) $observacion) === '') {
            throw new DomainException('Registra una observación cuando la cantidad recibida difiera de la enviada.');
        }

        return $cantidadRecibida;
    }
}
