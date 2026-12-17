<?php

namespace Tests\Unit;

use App\Enums\TipoIntencionChatbot;
use App\Services\Chatbot\InterpreteIntencionReglas;
use PHPUnit\Framework\TestCase;

class InterpreteIntencionReglasTest extends TestCase
{
    public function test_reconoce_consulta_de_stock_y_extrae_el_nombre_del_producto(): void
    {
        $intencion = (new InterpreteIntencionReglas)->interpretar('¿Cuál es el stock de Leche entera?');

        $this->assertSame(TipoIntencionChatbot::STOCK_PRODUCTO, $intencion->tipo);
        $this->assertSame('leche entera', $intencion->terminoProducto);
    }

    public function test_reconoce_disponibilidad_por_sucursal(): void
    {
        $intencion = (new InterpreteIntencionReglas)->interpretar(
            '¿En qué sucursal hay disponibilidad de Aceite?',
        );

        $this->assertSame(TipoIntencionChatbot::DISPONIBILIDAD_SUCURSAL, $intencion->tipo);
        $this->assertSame('aceite', $intencion->terminoProducto);
    }

    public function test_reconoce_productos_bajo_minimo(): void
    {
        $intencion = (new InterpreteIntencionReglas)->interpretar('¿Qué productos están bajo el mínimo?');

        $this->assertSame(TipoIntencionChatbot::PRODUCTOS_BAJO_MINIMO, $intencion->tipo);
        $this->assertNull($intencion->terminoProducto);
    }

    public function test_pide_producto_cuando_la_consulta_de_stock_no_lo_indica(): void
    {
        $intencion = (new InterpreteIntencionReglas)->interpretar('Consulta el stock');

        $this->assertSame(TipoIntencionChatbot::STOCK_PRODUCTO, $intencion->tipo);
        $this->assertNull($intencion->terminoProducto);
    }

    public function test_pide_producto_cuando_se_pregunta_disponibilidad_sin_nombre(): void
    {
        $intencion = (new InterpreteIntencionReglas)->interpretar(
            '¿En qué sucursal hay disponibilidad?',
        );

        $this->assertSame(TipoIntencionChatbot::DISPONIBILIDAD_SUCURSAL, $intencion->tipo);
        $this->assertNull($intencion->terminoProducto);
    }

    public function test_no_infiere_intenciones_fuera_de_las_consultas_predefinidas(): void
    {
        $intencion = (new InterpreteIntencionReglas)->interpretar('Registra una venta de leche');

        $this->assertSame(TipoIntencionChatbot::NO_RECONOCIDA, $intencion->tipo);
        $this->assertNull($intencion->terminoProducto);
    }
}
