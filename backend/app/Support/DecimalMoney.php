<?php

namespace App\Support;

use DomainException;

class DecimalMoney
{
    public static function normalizar(string $cantidad, bool $permitirCero = true): string
    {
        if (! preg_match('/^\d+(?:\.\d{1,2})?$/', $cantidad)) {
            throw new DomainException('El importe debe ser decimal y tener como máximo dos decimales.');
        }

        $normalizada = bcadd($cantidad, '0', 2);

        if (strlen(explode('.', $normalizada)[0]) > 10) {
            throw new DomainException('El importe supera el máximo permitido.');
        }

        if (! $permitirCero && bccomp($normalizada, '0', 2) <= 0) {
            throw new DomainException('El importe debe ser mayor que cero.');
        }

        return $normalizada;
    }

    public static function multiplicarCantidadPorPrecio(string $cantidad, string $precio): string
    {
        $cantidadNormalizada = self::normalizarCantidad($cantidad);
        $precioNormalizado = self::normalizar($precio);
        $importeSinRedondear = bcmul($cantidadNormalizada, $precioNormalizado, 5);

        return self::redondear($importeSinRedondear);
    }

    public static function sumar(string $izquierda, string $derecha): string
    {
        return self::normalizar(bcadd(self::normalizar($izquierda), self::normalizar($derecha), 2));
    }

    public static function restar(string $izquierda, string $derecha): string
    {
        $resultado = bcsub(self::normalizar($izquierda), self::normalizar($derecha), 2);

        if (bccomp($resultado, '0', 2) < 0) {
            throw new DomainException('El descuento no puede superar el subtotal.');
        }

        return self::normalizar($resultado);
    }

    public static function normalizarCantidad(string $cantidad): string
    {
        if (! preg_match('/^\d+(?:\.\d{1,3})?$/', $cantidad)) {
            throw new DomainException('La cantidad debe tener como máximo tres decimales.');
        }

        $parteEntera = ltrim(explode('.', $cantidad)[0], '0');
        if (strlen($parteEntera) > 9) {
            throw new DomainException('La cantidad supera el máximo permitido.');
        }

        return bcadd($cantidad, '0', 3);
    }

    private static function redondear(string $importe): string
    {
        if (! preg_match('/^\d+(?:\.\d+)?$/', $importe)) {
            throw new DomainException('No se pudo calcular el importe.');
        }

        [$entero, $fraccion] = array_pad(explode('.', $importe, 2), 2, '');
        $fraccion = str_pad($fraccion, 3, '0');
        $resultado = $entero.'.'.substr($fraccion, 0, 2);

        if ((int) $fraccion[2] >= 5) {
            $resultado = bcadd($resultado, '0.01', 2);
        }

        return self::normalizar($resultado);
    }
}
