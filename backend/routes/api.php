<?php

use App\Http\Controllers\Api\AlertaInventarioController;
use App\Http\Controllers\Api\AlmacenController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BitacoraController;
use App\Http\Controllers\Api\CategoriaController;
use App\Http\Controllers\Api\ChatbotController;
use App\Http\Controllers\Api\ClienteController;
use App\Http\Controllers\Api\CompraController;
use App\Http\Controllers\Api\InventarioController;
use App\Http\Controllers\Api\PanelController;
use App\Http\Controllers\Api\ProductoController;
use App\Http\Controllers\Api\ProveedorController;
use App\Http\Controllers\Api\ReportesController;
use App\Http\Controllers\Api\RolPermisoController;
use App\Http\Controllers\Api\SucursalController;
use App\Http\Controllers\Api\TransferenciaController;
use App\Http\Controllers\Api\UsuarioController;
use App\Http\Controllers\Api\VentaController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['estado' => 'ok']));

Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1');
    Route::middleware('auth:api')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });
});

Route::middleware(['auth:api', 'alcance.sucursal'])->group(function () {
    Route::apiResource('sucursales', SucursalController::class)
        ->only(['index', 'show'])
        ->middleware('permiso:sucursales.ver')
        ->parameters(['sucursales' => 'sucursal']);
    Route::post('sucursales', [SucursalController::class, 'store'])
        ->middleware(['permiso:sucursales.gestionar', 'rol:ADMIN_GENERAL']);
    Route::match(['put', 'patch'], 'sucursales/{sucursal}', [SucursalController::class, 'update'])
        ->middleware('permiso:sucursales.gestionar');
    Route::delete('sucursales/{sucursal}', [SucursalController::class, 'destroy'])
        ->middleware(['permiso:sucursales.gestionar', 'rol:ADMIN_GENERAL']);
    Route::apiResource('almacenes', AlmacenController::class)
        ->only(['index', 'show'])
        ->middleware('permiso:inventario.ver')
        ->parameters(['almacenes' => 'almacen']);
    Route::apiResource('almacenes', AlmacenController::class)
        ->only(['store', 'update', 'destroy'])
        ->middleware('permiso:inventario.ajustar')
        ->parameters(['almacenes' => 'almacen']);
    Route::apiResource('usuarios', UsuarioController::class)
        ->middleware('permiso:usuarios.gestionar')
        ->parameters(['usuarios' => 'usuario']);
    Route::apiResource('categorias', CategoriaController::class)
        ->only(['index', 'show'])
        ->middleware('permiso:catalogo.ver')
        ->parameters(['categorias' => 'categoria']);
    Route::apiResource('productos', ProductoController::class)
        ->only(['index', 'show'])
        ->middleware('permiso:catalogo.ver')
        ->parameters(['productos' => 'producto']);
    Route::apiResource('categorias', CategoriaController::class)
        ->only(['store', 'update', 'destroy'])
        ->middleware(['permiso:catalogo.gestionar', 'rol:ADMIN_GENERAL'])
        ->parameters(['categorias' => 'categoria']);
    Route::apiResource('productos', ProductoController::class)
        ->only(['store', 'update', 'destroy'])
        ->middleware(['permiso:catalogo.gestionar', 'rol:ADMIN_GENERAL'])
        ->parameters(['productos' => 'producto']);
    Route::get('roles', [RolPermisoController::class, 'roles'])
        ->middleware(['permiso:usuarios.gestionar', 'rol:ADMIN_GENERAL']);
    Route::get('permisos', [RolPermisoController::class, 'permisos'])
        ->middleware(['permiso:usuarios.gestionar', 'rol:ADMIN_GENERAL']);
    Route::patch('roles/{rol}', [RolPermisoController::class, 'updateRol'])
        ->middleware(['permiso:usuarios.gestionar', 'rol:ADMIN_GENERAL']);
});

Route::middleware('auth:api')->prefix('inventario')->group(function () {
    Route::middleware('permiso:inventario.ver')->group(function () {
        Route::get('/sucursales', [InventarioController::class, 'sucursales']);
        Route::get('/almacenes', [InventarioController::class, 'almacenes']);
        Route::get('/productos', [InventarioController::class, 'productos']);
        Route::get('/', [InventarioController::class, 'index']);
        Route::get('/movimientos', [InventarioController::class, 'movimientos']);
    });

    Route::post('/ajustes', [InventarioController::class, 'ajustar'])
        ->middleware('permiso:inventario.ajustar');
});

Route::middleware('auth:api')->group(function () {
    Route::get('panel', [PanelController::class, 'index']);
    Route::post('chatbot/consultar', [ChatbotController::class, 'consultar'])
        ->middleware(['permiso:chatbot.usar', 'throttle:20,1']);
    Route::get('reportes/{tipo}/csv', [ReportesController::class, 'csv'])->middleware('permiso:reportes.ver');
    Route::get('reportes/{tipo}', [ReportesController::class, 'index'])->middleware('permiso:reportes.ver');

    Route::apiResource('clientes', ClienteController::class)
        ->parameters(['clientes' => 'cliente'])
        ->only(['index', 'show'])
        ->middleware('permiso:ventas.ver');
    Route::apiResource('clientes', ClienteController::class)
        ->parameters(['clientes' => 'cliente'])
        ->only(['store', 'update', 'destroy'])
        ->middleware('permiso:ventas.crear');

    Route::apiResource('proveedores', ProveedorController::class)
        ->parameters(['proveedores' => 'proveedor'])
        ->only(['index', 'show'])
        ->middleware('permiso:compras.ver');
    Route::apiResource('proveedores', ProveedorController::class)
        ->parameters(['proveedores' => 'proveedor'])
        ->only(['store', 'update', 'destroy'])
        ->middleware('permiso:compras.gestionar');

    Route::get('ventas', [VentaController::class, 'index'])->middleware('permiso:ventas.ver');
    Route::post('ventas', [VentaController::class, 'store'])->middleware('permiso:ventas.crear');
    Route::get('ventas/{venta}', [VentaController::class, 'show'])->middleware('permiso:ventas.ver');
    Route::get('ventas/{venta}/comprobante', [VentaController::class, 'comprobante'])->middleware('permiso:ventas.ver');
    Route::post('ventas/{venta}/anular', [VentaController::class, 'anular'])->middleware('permiso:ventas.anular');

    Route::get('compras', [CompraController::class, 'index'])->middleware('permiso:compras.ver');
    Route::post('compras', [CompraController::class, 'store'])->middleware('permiso:compras.gestionar');
    Route::get('compras/{compra}', [CompraController::class, 'show'])->middleware('permiso:compras.ver');
    Route::get('compras/{compra}/comprobante', [CompraController::class, 'comprobante'])->middleware('permiso:compras.ver');
    Route::patch('compras/{compra}/recibir', [CompraController::class, 'recibir'])->middleware('permiso:compras.gestionar');
    Route::patch('compras/{compra}/anular', [CompraController::class, 'anular'])->middleware('permiso:compras.gestionar');

    Route::get('transferencias', [TransferenciaController::class, 'index'])->middleware('permiso:transferencias.ver');
    Route::get('transferencias/opciones', [TransferenciaController::class, 'opciones'])->middleware('permiso:transferencias.solicitar');
    Route::post('transferencias', [TransferenciaController::class, 'store'])->middleware('permiso:transferencias.solicitar');
    Route::get('transferencias/{transferencia}', [TransferenciaController::class, 'show'])->middleware('permiso:transferencias.ver');
    Route::patch('transferencias/{transferencia}/autorizar', [TransferenciaController::class, 'autorizar'])->middleware('permiso:transferencias.autorizar');
    Route::patch('transferencias/{transferencia}/despachar', [TransferenciaController::class, 'despachar'])->middleware('permiso:transferencias.despachar');
    Route::patch('transferencias/{transferencia}/recibir', [TransferenciaController::class, 'recibir'])->middleware('permiso:transferencias.recibir');
    Route::patch('transferencias/{transferencia}/rechazar', [TransferenciaController::class, 'rechazar'])->middleware('permiso:transferencias.autorizar');
    Route::patch('transferencias/{transferencia}/cancelar', [TransferenciaController::class, 'cancelar'])->middleware('permiso:transferencias.solicitar');

    Route::get('alertas', [AlertaInventarioController::class, 'index'])->middleware('permiso:reportes.ver');
    Route::get('bitacora', [BitacoraController::class, 'index'])->middleware('permiso:bitacora.ver');
});
