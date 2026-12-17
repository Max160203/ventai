<?php

namespace Tests\Unit;

use App\Enums\TipoAjusteInventario;
use App\Enums\TipoMovimientoInventario;
use App\Models\Rol;
use App\Models\Usuario;
use App\Services\InventarioService;
use App\Services\SucursalScopeService;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use PHPUnit\Framework\TestCase;

class InventarioServiceTest extends TestCase
{
    public function test_calcula_ajustes_con_precision_de_tres_decimales(): void
    {
        $this->assertSame(
            '1.375',
            InventarioService::calcularNuevaCantidad('1.250', '0.125', TipoAjusteInventario::ENTRADA)
        );
        $this->assertSame(
            '0.250',
            InventarioService::calcularNuevaCantidad('1.250', '1.000', TipoAjusteInventario::SALIDA)
        );
    }

    public function test_rechaza_ajustes_que_dejan_stock_negativo(): void
    {
        $this->expectException(DomainException::class);

        InventarioService::calcularNuevaCantidad('1.000', '1.001', TipoAjusteInventario::SALIDA);
    }

    public function test_calcula_movimientos_comerciales_y_rechaza_stock_negativo(): void
    {
        $this->assertSame(
            '1.375',
            InventarioService::calcularCantidadMovimiento('1.250', '0.125', TipoMovimientoInventario::ENTRADA_COMPRA)
        );
        $this->assertSame(
            '0.250',
            InventarioService::calcularCantidadMovimiento('1.250', '1.000', TipoMovimientoInventario::SALIDA_VENTA)
        );

        $this->expectException(DomainException::class);
        InventarioService::calcularCantidadMovimiento('1.000', '1.001', TipoMovimientoInventario::SALIDA_VENTA);
    }

    public function test_usa_el_minimo_del_almacen_y_recurre_al_minimo_general_si_es_cero(): void
    {
        $this->assertSame('1.500', InventarioService::stockMinimoEfectivo('1.500', '3.000'));
        $this->assertSame('3.000', InventarioService::stockMinimoEfectivo('0.000', '3.000'));
    }

    public function test_el_alcance_ordinario_se_deriva_de_la_sucursal_del_usuario(): void
    {
        $service = new InventarioService;
        $usuario = $this->usuario('ADMIN_SUCURSAL', 12);

        $this->assertSame(12, $service->resolverSucursal($usuario, null));
    }

    public function test_no_permite_consultar_otra_sucursal(): void
    {
        $service = new InventarioService;
        $usuario = $this->usuario('ALMACEN', 12);

        $this->expectException(AuthorizationException::class);
        $service->resolverSucursal($usuario, 13);
    }

    public function test_administrador_general_puede_consultar_cualquier_sucursal(): void
    {
        $service = new InventarioService;
        $usuario = $this->usuario('ADMIN_GENERAL', null);

        $this->assertSame(13, $service->resolverSucursal($usuario, 13));
        $this->assertNull($service->resolverSucursal($usuario, null));
    }

    public function test_nombre_actual_del_administrador_general_mantiene_acceso_global_hasta_el_renombre(): void
    {
        $service = new InventarioService;
        $usuario = $this->usuario('Administrador', null);

        $this->assertSame(13, $service->resolverSucursal($usuario, 13));
    }

    public function test_gerente_no_recibe_acceso_global_por_compatibilidad(): void
    {
        $service = new InventarioService;
        $usuario = $this->usuario('Gerente', null);

        $this->expectException(AuthorizationException::class);
        $service->resolverSucursal($usuario, null);
    }

    public function test_gerente_solo_puede_consultar_su_sucursal(): void
    {
        $service = new SucursalScopeService;
        $usuario = $this->usuario('GERENTE', 12);

        $this->assertSame(12, $service->resolver($usuario, null, true));

        $this->expectException(AuthorizationException::class);
        $service->resolver($usuario, 12, false);
    }

    public function test_auditor_no_tiene_acceso_mientras_el_rol_no_este_habilitado(): void
    {
        $service = new InventarioService;
        $usuario = $this->usuario('AUDITOR', null);

        $this->expectException(AuthorizationException::class);
        $service->resolverSucursal($usuario, 13);
    }

    private function usuario(string $rol, ?int $idSucursal): Usuario
    {
        $usuario = new Usuario;
        $usuario->setAttribute('id_usuario', 1);
        $usuario->setAttribute('id_sucursal', $idSucursal);
        $usuario->setRelation('rol', new Rol(['nombre' => $rol]));

        return $usuario;
    }
}
