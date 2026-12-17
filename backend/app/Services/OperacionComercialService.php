<?php

namespace App\Services;

use App\Enums\EstadoCompra;
use App\Enums\EstadoComprobante;
use App\Enums\EstadoVenta;
use App\Enums\TipoComprobante;
use App\Enums\TipoMovimientoInventario;
use App\Models\Almacen;
use App\Models\BitacoraAuditoria;
use App\Models\Cliente;
use App\Models\Compra;
use App\Models\Comprobante;
use App\Models\DetalleCompra;
use App\Models\DetalleVenta;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Usuario;
use App\Models\Venta;
use App\Support\DecimalMoney;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OperacionComercialService
{
    public function __construct(
        private readonly InventarioService $inventario,
        private readonly SucursalScopeService $sucursales,
    ) {}

    public function listarVentas(Usuario $usuario, array $filtros): LengthAwarePaginator
    {
        $sucursal = $this->sucursales->resolver(
            $usuario,
            isset($filtros['id_sucursal']) ? (int) $filtros['id_sucursal'] : null,
            true,
        );

        return $this->filtrarDocumentos(Venta::query()->with(['cliente', 'detalles.producto']), $sucursal, $filtros)
            ->orderByDesc('fecha')
            ->orderByDesc('id_venta')
            ->paginate((int) ($filtros['por_pagina'] ?? 20))
            ->withQueryString();
    }

    public function obtenerVenta(Usuario $usuario, int $idVenta): Venta
    {
        $sucursal = $this->sucursales->resolver($usuario, null, true);

        return $this->consultaVenta($sucursal)
            ->with(['cliente', 'detalles.producto', 'almacen', 'sucursal', 'usuario'])
            ->whereKey($idVenta)
            ->firstOrFail();
    }

    public function crearVenta(Usuario $usuario, array $datos, ?string $direccionIp): Venta
    {
        $idSucursal = $this->resolverSucursalEscritura($usuario, $datos['id_sucursal'] ?? null);

        return DB::transaction(function () use ($usuario, $datos, $direccionIp, $idSucursal): Venta {
            $cliente = null;
            if (! empty($datos['id_cliente'])) {
                $cliente = Cliente::query()
                    ->whereKey($datos['id_cliente'])
                    ->lockForUpdate()
                    ->firstOrFail();

                if (! $cliente->estado) {
                    throw new DomainException('No se puede registrar una venta a un cliente inactivo.');
                }
            }

            $lineas = $this->prepararLineasVenta($datos['items']);
            $productos = $this->bloquearProductos(array_column($lineas, 'id_producto'));
            $almacen = $this->validarAlmacen($datos['id_almacen'], $idSucursal);
            $subtotal = '0.00';
            $descuentoTotal = '0.00';
            $lineasDetalle = [];
            $lineasInventario = [];

            foreach ($lineas as $linea) {
                $producto = $productos->get($linea['id_producto']);
                if (! $producto || $producto->estado !== 'ACTIVO') {
                    throw new DomainException('Uno o más productos no están disponibles para la venta.');
                }

                $precio = DecimalMoney::normalizar((string) $producto->precio_venta);
                $importeBruto = DecimalMoney::multiplicarCantidadPorPrecio($linea['cantidad'], $precio);
                $descuento = DecimalMoney::normalizar((string) ($linea['descuento'] ?? '0'));
                $importeNeto = DecimalMoney::restar($importeBruto, $descuento);
                $subtotal = DecimalMoney::sumar($subtotal, $importeBruto);
                $descuentoTotal = DecimalMoney::sumar($descuentoTotal, $descuento);

                $lineasDetalle[] = [
                    'id_producto' => $producto->id_producto,
                    'cantidad' => $linea['cantidad'],
                    'precio_unitario' => $precio,
                    'descuento' => $descuento,
                    'subtotal' => $importeNeto,
                ];
                $lineasInventario[] = [
                    'id_producto' => $producto->id_producto,
                    'cantidad' => $linea['cantidad'],
                ];
            }

            $total = DecimalMoney::restar($subtotal, $descuentoTotal);
            $venta = Venta::query()->create([
                'id_sucursal' => $idSucursal,
                'id_almacen' => $almacen->id_almacen,
                'id_cliente' => $cliente?->id_cliente,
                'id_usuario' => $usuario->id_usuario,
                'numero' => 'VTA-PEND-'.Str::upper(bin2hex(random_bytes(5))),
                'fecha' => now(),
                'estado' => EstadoVenta::CONFIRMADA->value,
                'subtotal' => $subtotal,
                'descuento' => $descuentoTotal,
                'impuesto' => '0.00',
                'total' => $total,
                'metodo_pago' => $datos['metodo_pago'],
            ]);

            $venta->numero = sprintf('VTA-%s-%06d', $venta->fecha->format('Ymd'), $venta->id_venta);
            $venta->save();

            foreach ($lineasDetalle as $detalle) {
                DetalleVenta::query()->create(['id_venta' => $venta->id_venta] + $detalle);
            }

            $this->inventario->registrarOperacion(
                $usuario,
                $almacen->id_almacen,
                $lineasInventario,
                TipoMovimientoInventario::SALIDA_VENTA,
                'VENTA',
                $venta->id_venta,
                'Venta '.$venta->numero,
                $idSucursal,
                $direccionIp,
            );

            $this->crearComprobante(TipoComprobante::VENTA, $venta->id_venta, null, $venta->numero, $total);
            $this->registrarAuditoria($usuario, $idSucursal, 'ventas', $venta->id_venta, 'CREAR_VENTA', [
                'numero' => $venta->numero,
                'total' => $total,
            ], $direccionIp);

            return $this->consultaVenta($idSucursal)
                ->with(['cliente', 'detalles.producto', 'almacen', 'sucursal', 'usuario'])
                ->whereKey($venta->id_venta)
                ->firstOrFail();
        }, 3);
    }

    public function anularVenta(Usuario $usuario, int $idVenta, ?string $direccionIp): Venta
    {
        $sucursal = $this->sucursales->resolver($usuario, null, false);

        return DB::transaction(function () use ($usuario, $idVenta, $sucursal, $direccionIp): Venta {
            $venta = $this->consultaVenta($sucursal)
                ->with('detalles')
                ->whereKey($idVenta)
                ->lockForUpdate()
                ->firstOrFail();

            if ($venta->estado !== EstadoVenta::CONFIRMADA->value) {
                throw new DomainException('Solo se pueden anular ventas confirmadas.');
            }

            $lineas = $venta->detalles->map(fn (DetalleVenta $detalle) => [
                'id_producto' => $detalle->id_producto,
                'cantidad' => (string) $detalle->cantidad,
            ])->all();

            $this->inventario->registrarOperacion(
                $usuario,
                $venta->id_almacen,
                $lineas,
                TipoMovimientoInventario::ANULACION_VENTA,
                'VENTA',
                $venta->id_venta,
                'Anulación de venta '.$venta->numero,
                $venta->id_sucursal,
                $direccionIp,
            );

            $venta->estado = EstadoVenta::ANULADA->value;
            $venta->save();
            Comprobante::query()->where('id_venta', $venta->id_venta)->update(['estado' => EstadoComprobante::ANULADO->value]);
            $this->registrarAuditoria($usuario, $venta->id_sucursal, 'ventas', $venta->id_venta, 'ANULAR_VENTA', [
                'numero' => $venta->numero,
            ], $direccionIp);

            return $this->consultaVenta($venta->id_sucursal)
                ->with(['cliente', 'detalles.producto', 'almacen', 'sucursal', 'usuario'])
                ->whereKey($venta->id_venta)
                ->firstOrFail();
        }, 3);
    }

    public function listarCompras(Usuario $usuario, array $filtros): LengthAwarePaginator
    {
        $sucursal = $this->sucursales->resolver(
            $usuario,
            isset($filtros['id_sucursal']) ? (int) $filtros['id_sucursal'] : null,
            true,
        );

        return $this->filtrarDocumentos(Compra::query()->with(['proveedor', 'detalles.producto']), $sucursal, $filtros)
            ->orderByDesc('fecha')
            ->orderByDesc('id_compra')
            ->paginate((int) ($filtros['por_pagina'] ?? 20))
            ->withQueryString();
    }

    public function obtenerCompra(Usuario $usuario, int $idCompra): Compra
    {
        $sucursal = $this->sucursales->resolver($usuario, null, true);

        return $this->consultaCompra($sucursal)
            ->with(['proveedor', 'detalles.producto', 'almacen', 'sucursal', 'usuario'])
            ->whereKey($idCompra)
            ->firstOrFail();
    }

    public function crearCompra(Usuario $usuario, array $datos, ?string $direccionIp): Compra
    {
        $idSucursal = $this->resolverSucursalEscritura($usuario, $datos['id_sucursal'] ?? null);

        return DB::transaction(function () use ($usuario, $datos, $direccionIp, $idSucursal): Compra {
            $proveedor = Proveedor::query()
                ->whereKey($datos['id_proveedor'])
                ->lockForUpdate()
                ->firstOrFail();

            if (! $proveedor->estado) {
                throw new DomainException('No se puede registrar una compra a un proveedor inactivo.');
            }

            $lineas = $this->prepararLineasCompra($datos['items']);
            $productos = $this->bloquearProductos(array_column($lineas, 'id_producto'));
            $almacen = $this->validarAlmacen($datos['id_almacen'], $idSucursal);
            $subtotal = '0.00';
            $lineasDetalle = [];

            foreach ($lineas as $linea) {
                $producto = $productos->get($linea['id_producto']);
                if (! $producto || $producto->estado !== 'ACTIVO') {
                    throw new DomainException('Uno o más productos no están disponibles para la compra.');
                }

                $costo = DecimalMoney::normalizar($linea['costo_unitario']);
                $importe = DecimalMoney::multiplicarCantidadPorPrecio($linea['cantidad'], $costo);
                $subtotal = DecimalMoney::sumar($subtotal, $importe);
                $lineasDetalle[] = [
                    'id_producto' => $producto->id_producto,
                    'cantidad' => $linea['cantidad'],
                    'costo_unitario' => $costo,
                    'subtotal' => $importe,
                ];
            }

            $compra = Compra::query()->create([
                'id_sucursal' => $idSucursal,
                'id_almacen' => $almacen->id_almacen,
                'id_proveedor' => $proveedor->id_proveedor,
                'id_usuario' => $usuario->id_usuario,
                'numero' => 'CMP-PEND-'.Str::upper(bin2hex(random_bytes(5))),
                'fecha' => now(),
                'estado' => EstadoCompra::REGISTRADA->value,
                'subtotal' => $subtotal,
                'impuesto' => '0.00',
                'total' => $subtotal,
                'observacion' => $datos['observacion'] ?? '',
            ]);

            $compra->numero = sprintf('CMP-%s-%06d', $compra->fecha->format('Ymd'), $compra->id_compra);
            $compra->save();

            foreach ($lineasDetalle as $detalle) {
                DetalleCompra::query()->create(['id_compra' => $compra->id_compra] + $detalle);
            }

            $this->crearComprobante(TipoComprobante::COMPRA, null, $compra->id_compra, $compra->numero, $subtotal);
            $this->registrarAuditoria($usuario, $idSucursal, 'compras', $compra->id_compra, 'CREAR_COMPRA', [
                'numero' => $compra->numero,
                'total' => $subtotal,
            ], $direccionIp);

            return $this->consultaCompra($idSucursal)
                ->with(['proveedor', 'detalles.producto', 'almacen', 'sucursal', 'usuario'])
                ->whereKey($compra->id_compra)
                ->firstOrFail();
        }, 3);
    }

    public function recibirCompra(Usuario $usuario, int $idCompra, ?string $direccionIp): Compra
    {
        $sucursal = $this->sucursales->resolver($usuario, null, false);

        return DB::transaction(function () use ($usuario, $idCompra, $sucursal, $direccionIp): Compra {
            $compra = $this->consultaCompra($sucursal)
                ->with('detalles')
                ->whereKey($idCompra)
                ->lockForUpdate()
                ->firstOrFail();

            if ($compra->estado !== EstadoCompra::REGISTRADA->value) {
                throw new DomainException('Solo se pueden recibir compras registradas.');
            }

            $lineas = $compra->detalles->map(fn (DetalleCompra $detalle) => [
                'id_producto' => $detalle->id_producto,
                'cantidad' => (string) $detalle->cantidad,
                'costo_unitario' => (string) $detalle->costo_unitario,
            ])->all();

            $this->inventario->registrarOperacion(
                $usuario,
                $compra->id_almacen,
                $lineas,
                TipoMovimientoInventario::ENTRADA_COMPRA,
                'COMPRA',
                $compra->id_compra,
                'Recepción de compra '.$compra->numero,
                $compra->id_sucursal,
                $direccionIp,
            );

            $compra->estado = EstadoCompra::RECIBIDA->value;
            $compra->save();
            $this->registrarAuditoria($usuario, $compra->id_sucursal, 'compras', $compra->id_compra, 'RECIBIR_COMPRA', [
                'numero' => $compra->numero,
            ], $direccionIp);

            return $this->consultaCompra($compra->id_sucursal)
                ->with(['proveedor', 'detalles.producto', 'almacen', 'sucursal', 'usuario'])
                ->whereKey($compra->id_compra)
                ->firstOrFail();
        }, 3);
    }

    public function anularCompra(Usuario $usuario, int $idCompra, ?string $direccionIp): Compra
    {
        $sucursal = $this->sucursales->resolver($usuario, null, false);

        return DB::transaction(function () use ($usuario, $idCompra, $sucursal, $direccionIp): Compra {
            $compra = $this->consultaCompra($sucursal)
                ->with('detalles')
                ->whereKey($idCompra)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($compra->estado, [EstadoCompra::REGISTRADA->value, EstadoCompra::RECIBIDA->value], true)) {
                throw new DomainException('La compra ya fue anulada o no se puede anular.');
            }

            if ($compra->estado === EstadoCompra::RECIBIDA->value) {
                $lineas = $compra->detalles->map(fn (DetalleCompra $detalle) => [
                    'id_producto' => $detalle->id_producto,
                    'cantidad' => (string) $detalle->cantidad,
                    'costo_unitario' => (string) $detalle->costo_unitario,
                ])->all();

                $this->inventario->registrarOperacion(
                    $usuario,
                    $compra->id_almacen,
                    $lineas,
                    TipoMovimientoInventario::ANULACION_COMPRA,
                    'COMPRA',
                    $compra->id_compra,
                    'Anulación de compra '.$compra->numero,
                    $compra->id_sucursal,
                    $direccionIp,
                );
            }

            $compra->estado = EstadoCompra::ANULADA->value;
            $compra->save();
            Comprobante::query()->where('id_compra', $compra->id_compra)->update(['estado' => EstadoComprobante::ANULADO->value]);
            $this->registrarAuditoria($usuario, $compra->id_sucursal, 'compras', $compra->id_compra, 'ANULAR_COMPRA', [
                'numero' => $compra->numero,
            ], $direccionIp);

            return $this->consultaCompra($compra->id_sucursal)
                ->with(['proveedor', 'detalles.producto', 'almacen', 'sucursal', 'usuario'])
                ->whereKey($compra->id_compra)
                ->firstOrFail();
        }, 3);
    }

    private function filtrarDocumentos(Builder $consulta, ?int $idSucursal, array $filtros): Builder
    {
        if ($idSucursal !== null) {
            $consulta->where('id_sucursal', $idSucursal);
        }

        if (! empty($filtros['estado'])) {
            $consulta->where('estado', $filtros['estado']);
        }

        if (! empty($filtros['desde'])) {
            $consulta->whereDate('fecha', '>=', $filtros['desde']);
        }

        if (! empty($filtros['hasta'])) {
            $consulta->whereDate('fecha', '<=', $filtros['hasta']);
        }

        if (! empty($filtros['buscar'])) {
            $buscar = $filtros['buscar'];
            $consulta->where(function (Builder $consulta) use ($buscar): void {
                $consulta->where('numero', 'ilike', "%{$buscar}%");
            });
        }

        return $consulta;
    }

    private function consultaVenta(?int $idSucursal): Builder
    {
        return Venta::query()->when($idSucursal !== null, fn (Builder $consulta) => $consulta->where('id_sucursal', $idSucursal));
    }

    private function consultaCompra(?int $idSucursal): Builder
    {
        return Compra::query()->when($idSucursal !== null, fn (Builder $consulta) => $consulta->where('id_sucursal', $idSucursal));
    }

    private function resolverSucursalEscritura(Usuario $usuario, mixed $idSolicitada): int
    {
        $idSucursal = $this->sucursales->resolver(
            $usuario,
            $idSolicitada === null ? null : (int) $idSolicitada,
            false,
        );

        if ($idSucursal === null) {
            throw new DomainException('Debe seleccionar una sucursal para esta operación.');
        }

        return $idSucursal;
    }

    private function validarAlmacen(int $idAlmacen, int $idSucursal): Almacen
    {
        $almacen = Almacen::query()
            ->whereKey($idAlmacen)
            ->lockForUpdate()
            ->firstOrFail();

        if ((int) $almacen->id_sucursal !== $idSucursal) {
            throw new AuthorizationException('El almacén no pertenece a la sucursal de la operación.');
        }

        if ($almacen->estado !== 'ACTIVO') {
            throw new DomainException('No se puede operar sobre un almacén inactivo.');
        }

        return $almacen;
    }

    private function bloquearProductos(array $ids): Collection
    {
        sort($ids, SORT_NUMERIC);

        return Producto::query()
            ->whereIn('id_producto', $ids)
            ->orderBy('id_producto')
            ->lockForUpdate()
            ->get()
            ->keyBy('id_producto');
    }

    private function prepararLineasVenta(array $lineas): array
    {
        return array_map(fn (array $linea) => [
            'id_producto' => (int) $linea['id_producto'],
            'cantidad' => DecimalMoney::normalizarCantidad((string) $linea['cantidad']),
            'descuento' => (string) ($linea['descuento'] ?? '0'),
        ], $lineas);
    }

    private function prepararLineasCompra(array $lineas): array
    {
        return array_map(fn (array $linea) => [
            'id_producto' => (int) $linea['id_producto'],
            'cantidad' => DecimalMoney::normalizarCantidad((string) $linea['cantidad']),
            'costo_unitario' => (string) $linea['costo_unitario'],
        ], $lineas);
    }

    private function crearComprobante(
        TipoComprobante $tipo,
        ?int $idVenta,
        ?int $idCompra,
        string $numero,
        string $total,
    ): Comprobante {
        return Comprobante::query()->create([
            'tipo' => $tipo->value,
            'id_venta' => $idVenta,
            'id_compra' => $idCompra,
            'numero' => $numero,
            'fecha_emision' => now(),
            'ruta_archivo' => null,
            'total' => $total,
            'estado' => EstadoComprobante::EMITIDO->value,
        ]);
    }

    private function registrarAuditoria(
        Usuario $usuario,
        int $idSucursal,
        string $tabla,
        int $idRegistro,
        string $accion,
        array $detalle,
        ?string $direccionIp,
    ): void {
        BitacoraAuditoria::query()->create([
            'id_usuario' => $usuario->id_usuario,
            'id_sucursal' => $idSucursal,
            'tabla_afectada' => $tabla,
            'id_registro' => $idRegistro,
            'accion' => $accion,
            'detalle' => json_encode($detalle, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'direccion_ip' => $direccionIp,
        ]);
    }
}
