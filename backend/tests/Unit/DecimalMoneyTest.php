<?php

namespace Tests\Unit;

use App\Support\DecimalMoney;
use DomainException;
use PHPUnit\Framework\TestCase;

class DecimalMoneyTest extends TestCase
{
    public function test_multiplica_cantidades_y_redondea_a_centavos(): void
    {
        $this->assertSame('1.01', DecimalMoney::multiplicarCantidadPorPrecio('0.5', '2.01'));
        $this->assertSame('1.00', DecimalMoney::multiplicarCantidadPorPrecio('0.5', '2.00'));
    }

    public function test_suma_y_resta_importes_sin_float(): void
    {
        $this->assertSame('10.10', DecimalMoney::sumar('0.10', '10.00'));
        $this->assertSame('9.90', DecimalMoney::restar('10.00', '0.10'));
    }

    public function test_rechaza_un_descuento_superior_al_subtotal(): void
    {
        $this->expectException(DomainException::class);

        DecimalMoney::restar('10.00', '10.01');
    }

    public function test_rechaza_importes_fuera_del_formato_decimal_admitido(): void
    {
        $this->expectException(DomainException::class);

        DecimalMoney::normalizar('1.001');
    }

    public function test_rechaza_cantidades_que_exceden_numeric_12_3(): void
    {
        $this->expectException(DomainException::class);

        DecimalMoney::normalizarCantidad('1000000000.000');
    }
}
