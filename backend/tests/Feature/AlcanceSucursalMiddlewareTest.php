<?php

namespace Tests\Feature;

use App\Http\Middleware\AlcanceSucursalMiddleware;
use App\Http\Middleware\RolMiddleware;
use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\Usuario;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AlcanceSucursalMiddlewareTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::bind('sucursal', function (string $id): Sucursal {
            $sucursal = new Sucursal;
            $sucursal->setAttribute('id_sucursal', (int) $id);

            return $sucursal;
        });

        Route::get('/api/_scope-test/sucursales/{sucursal}', fn () => response()->json(['ok' => true]))
            ->middleware([SubstituteBindings::class, AlcanceSucursalMiddleware::class]);
        Route::post('/api/_scope-test/sucursales/{sucursal}', fn () => response()->json(['ok' => true]))
            ->middleware([SubstituteBindings::class, AlcanceSucursalMiddleware::class]);
        Route::post('/api/_scope-test/catalogo', fn () => response()->json(['ok' => true]))
            ->middleware([AlcanceSucursalMiddleware::class, RolMiddleware::class.':ADMIN_GENERAL']);
    }

    public function test_bloquea_model_binding_de_otra_sucursal_y_permite_la_propia(): void
    {
        $this->actingAs($this->usuario('ADMIN_SUCURSAL', 12), 'api');

        $this->getJson('/api/_scope-test/sucursales/13')->assertForbidden();
        $this->getJson('/api/_scope-test/sucursales/12')->assertOk();
    }

    public function test_gerente_no_puede_usar_metodos_de_escritura(): void
    {
        $this->actingAs($this->usuario('GERENTE', 12), 'api');

        $this->postJson('/api/_scope-test/sucursales/12')->assertForbidden();
    }

    public function test_la_escritura_global_del_catalogo_requiere_admin_general(): void
    {
        $this->actingAs($this->usuario('ADMIN_SUCURSAL', 12), 'api');

        $this->postJson('/api/_scope-test/catalogo')->assertForbidden();
    }

    private function usuario(string $rol, int $idSucursal): Usuario
    {
        $usuario = new Usuario;
        $usuario->setAttribute('id_usuario', 1);
        $usuario->setAttribute('id_sucursal', $idSucursal);
        $usuario->setRelation('rol', new Rol(['nombre' => $rol]));

        return $usuario;
    }
}
