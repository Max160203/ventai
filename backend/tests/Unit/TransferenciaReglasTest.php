<?php

namespace Tests\Unit;

use App\Support\TransferenciaReglas;
use DomainException;
use PHPUnit\Framework\TestCase;

class TransferenciaReglasTest extends TestCase
{
    public function test_permite_despacho_parcial_pero_no_superior_a_lo_solicitado(): void
    {
        $this->assertSame('4.125', TransferenciaReglas::validarCantidadEnviada('5.000', '4.125'));
    }

    public function test_rechaza_despachar_mas_de_lo_solicitado(): void
    {
        $this->expectException(DomainException::class);

        TransferenciaReglas::validarCantidadEnviada('5.000', '5.001');
    }

    public function test_exige_observacion_si_la_recepcion_difiere_del_despacho(): void
    {
        $this->expectException(DomainException::class);

        TransferenciaReglas::validarCantidadRecibida('4.000', '3.500', null);
    }

    public function test_registra_recepcion_real_con_observacion_de_diferencia(): void
    {
        $this->assertSame(
            '3.500',
            TransferenciaReglas::validarCantidadRecibida('4.000', '3.500', 'Un paquete llegó dañado.')
        );
    }
}
