<?php

namespace App\Services;

use App\Enums\TipoAjusteInventario;
use App\Enums\TipoMovimientoInventario;
use App\Models\Almacen;
use App\Models\BitacoraAuditoria;
use App\Models\InventarioExistencia;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Models\Sucursal;
use App\Models\Usuario;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use LogicException;

class InventarioService
{
    public function sucursalesDisponibles(Usuario $usuario, ?int $idSucursal = null): Collection
    {
        $idSucursal = $this->resolverSucursal($usuario, $idSucursal);

        return Sucursal::query()
            ->where('estado', 'ACTIVA')
            ->when($idSucursal !== null, fn ($query) => $query->where('id_sucursal', $idSucursal))
            ->orderBy('nombre')
            ->get();
    }

    public function almacenesDisponibles(Usuario $usuario, ?int $idSucursal = null): Collection
    {
        $idSucursal = $this->resolverSucursal($usuario, $idSucursal);

        return Almacen::query()
            ->with('sucursal')
            ->where('estado', 'ACTIVO')
            ->when($idSucursal !== null, fn ($query) => $query->where('id_sucursal', $idSucursal))
            ->orderBy('nombre')
            ->get();
    }

    public function productosDisponibles(): Collection
    {
        return Producto::query()
            ->where('estado', 'ACTIVO')
            ->orderBy('nombre')
            ->get();
    }

    public function listarExistencias(Usuario $usuario, array $filtros): LengthAwarePaginator
    {
        $idSucursal = $this->resolverSucursal($usuario, $filtros['id_sucursal'] ?? null);
        $this->validarAlmacenFiltro($usuario, $filtros['id_almacen'] ?? null, $idSucursal);

        return InventarioExistencia::query()
            ->with(['producto', 'almacen'])
            ->whereHas('almacen', function ($query) use ($idSucursal, $filtros): void {
                if ($idSucursal !== null) {
                    $query->where('id_sucursal', $idSucursal);
                }

                if (isset($filtros['id_almacen'])) {
                    $query->where('id_almacen', $filtros['id_almacen']);
                }
            })
            ->when(isset($filtros['id_producto']), fn ($query) => $query->where('id_producto', $filtros['id_producto']))
            ->orderBy('id_almacen')
            ->orderBy('id_producto')
            ->paginate($filtros['por_pagina'] ?? 15);
    }

    public function listarMovimientos(Usuario $usuario, array $filtros): LengthAwarePaginator
    {
        $idSucursal = $this->resolverSucursal($usuario, $filtros['id_sucursal'] ?? null);
        $this->validarAlmacenFiltro($usuario, $filtros['id_almacen'] ?? null, $idSucursal);

        return MovimientoInventario::query()
            ->with(['producto', 'almacen'])
            ->whereHas('almacen', function ($query) use ($idSucursal, $filtros): void {
                if ($idSucursal !== null) {
                    $query->where('id_sucursal', $idSucursal);
                }

                if (isset($filtros['id_almacen'])) {
                    $query->where('id_almacen', $filtros['id_almacen']);
                }
            })
            ->when(isset($filtros['id_producto']), fn ($query) => $query->where('id_producto', $filtros['id_producto']))
            ->when(isset($filtros['desde']), fn ($query) => $query->where('fecha', '>=', $filtros['desde']))
            ->when(isset($filtros['hasta']), fn ($query) => $query->where('fecha', '<=', $filtros['hasta']))
            ->orderByDesc('fecha')
            ->orderByDesc('id_movimiento')
            ->paginate($filtros['por_pagina'] ?? 15);
    }

    public function ajustar(
        Usuario $usuario,
        array $datos,
        ?string $direccionIp = null,
    ): array {
        $this->assertPuedeAjustar($usuario);

        $tipo = TipoAjusteInventario::from($datos['tipo']);
        $cantidad = self::normalizarCantidad((string) $datos['cantidad']);

        return DB::transaction(function () use ($usuario, $datos, $tipo, $cantidad, $direccionIp): array {
            $producto = Producto::query()
                ->whereKey($datos['id_producto'])
                ->orderBy('id_producto')
                ->lockForUpdate()
                ->firstOrFail();

            $almacen = Almacen::query()
                ->whereKey($datos['id_almacen'])
                ->orderBy('id_almacen')
                ->lockForUpdate()
                ->firstOrFail();

            if ($producto->estado !== 'ACTIVO') {
                throw new DomainException('No se puede ajustar un producto inactivo.');
            }

            if ($almacen->estado !== 'ACTIVO') {
                throw new DomainException('No se puede ajustar un almacén inactivo.');
            }

            $this->autorizarAlmacen($usuario, $almacen, $datos['id_sucursal'] ?? null);

            $existencias = InventarioExistencia::query()
                ->where('id_producto', $producto->id_producto)
                ->where('id_almacen', $almacen->id_almacen)
                ->orderBy('id_existencia')
                ->lockForUpdate()
                ->get();

            if ($existencias->count() > 1) {
                throw new LogicException('Hay registros de existencia duplicados para el producto y almacén.');
            }

            $existencia = $existencias->first();

            if (! $existencia) {
                $existencia = InventarioExistencia::query()->create([
                    'id_producto' => $producto->id_producto,
                    'id_almacen' => $almacen->id_almacen,
                    'cantidad' => '0.000',
                    'stock_minimo' => '0.000',
                ]);
            }

            $cantidadAnterior = (string) $existencia->cantidad;
            $cantidadNueva = self::calcularNuevaCantidad($cantidadAnterior, $cantidad, $tipo);
            $existencia->cantidad = $cantidadNueva;
            $existencia->actualizado_en = now();
            $existencia->save();

            $movimiento = MovimientoInventario::query()->create([
                'id_producto' => $producto->id_producto,
                'id_almacen' => $almacen->id_almacen,
                'id_usuario' => $usuario->id_usuario,
                'tipo' => $tipo->value,
                'cantidad' => $cantidad,
                'costo_unitario' => $producto->costo_referencial,
                'motivo' => $datos['motivo'],
            ]);

            $auditoria = BitacoraAuditoria::query()->create([
                'id_usuario' => $usuario->id_usuario,
                'id_sucursal' => $almacen->id_sucursal,
                'tabla_afectada' => 'inventario_existencias',
                'id_registro' => $existencia->id_existencia,
                'accion' => $tipo->value,
                'detalle' => json_encode([
                    'id_producto' => $producto->id_producto,
                    'id_almacen' => $almacen->id_almacen,
                    'cantidad_anterior' => $cantidadAnterior,
                    'cantidad_ajustada' => $cantidad,
                    'cantidad_nueva' => $cantidadNueva,
                    'id_movimiento' => $movimiento->id_movimiento,
                    'motivo' => $datos['motivo'],
                ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'direccion_ip' => $direccionIp,
            ]);

            return [
                'existencia' => $existencia->load(['producto', 'almacen']),
                'movimiento' => $movimiento->load(['producto', 'almacen']),
                'auditoria' => $auditoria,
            ];
        }, 3);
    }

    public function registrarOperacion(
        Usuario $usuario,
        int $idAlmacen,
        array $lineas,
        TipoMovimientoInventario $tipo,
        ?string $referenciaTipo,
        ?int $referenciaId,
        string $motivo,
        ?int $idSucursalSolicitada = null,
        ?string $direccionIp = null,
    ): array {
        $this->assertPuedeAjustar($usuario);

        if ($lineas === []) {
            throw new DomainException('La operación debe incluir al menos un producto.');
        }

        $lineasPorProducto = [];
        foreach ($lineas as $linea) {
            $idProducto = (int) $linea['id_producto'];

            if (isset($lineasPorProducto[$idProducto])) {
                throw new DomainException('No se permiten productos duplicados en una operación.');
            }

            $lineasPorProducto[$idProducto] = [
                'id_producto' => $idProducto,
                'cantidad' => self::normalizarCantidad((string) $linea['cantidad']),
                'costo_unitario' => $linea['costo_unitario'] ?? null,
            ];

            if (bccomp($lineasPorProducto[$idProducto]['cantidad'], '0', 3) <= 0) {
                throw new DomainException('La cantidad del movimiento debe ser mayor que cero.');
            }
        }
        ksort($lineasPorProducto, SORT_NUMERIC);

        return DB::transaction(function () use (
            $usuario,
            $idAlmacen,
            $lineasPorProducto,
            $tipo,
            $referenciaTipo,
            $referenciaId,
            $motivo,
            $idSucursalSolicitada,
            $direccionIp,
        ): array {
            $productos = Producto::query()
                ->whereIn('id_producto', array_keys($lineasPorProducto))
                ->orderBy('id_producto')
                ->lockForUpdate()
                ->get()
                ->keyBy('id_producto');

            if ($productos->count() !== count($lineasPorProducto)) {
                throw new DomainException('Uno o más productos ya no están disponibles.');
            }

            $almacen = Almacen::query()
                ->whereKey($idAlmacen)
                ->orderBy('id_almacen')
                ->lockForUpdate()
                ->firstOrFail();

            $esReversion = in_array($tipo, [
                TipoMovimientoInventario::ANULACION_VENTA,
                TipoMovimientoInventario::ANULACION_COMPRA,
            ], true);

            if (! $esReversion && $almacen->estado !== 'ACTIVO') {
                throw new DomainException('No se puede operar sobre un almacén inactivo.');
            }

            foreach ($productos as $producto) {
                if (! $esReversion && $producto->estado !== 'ACTIVO') {
                    throw new DomainException('No se puede operar sobre un producto inactivo.');
                }
            }

            $this->autorizarAlmacen($usuario, $almacen, $idSucursalSolicitada);

            $existencias = InventarioExistencia::query()
                ->where('id_almacen', $almacen->id_almacen)
                ->whereIn('id_producto', array_keys($lineasPorProducto))
                ->orderBy('id_existencia')
                ->lockForUpdate()
                ->get()
                ->keyBy('id_producto');

            $resultados = [];

            foreach ($lineasPorProducto as $idProducto => $linea) {
                $producto = $productos->get($idProducto);
                $existencia = $existencias->get($idProducto);

                if (! $existencia) {
                    $existencia = InventarioExistencia::query()->create([
                        'id_producto' => $producto->id_producto,
                        'id_almacen' => $almacen->id_almacen,
                        'cantidad' => '0.000',
                        'stock_minimo' => '0.000',
                    ]);
                }

                $cantidadAnterior = (string) $existencia->cantidad;
                $cantidadNueva = self::calcularCantidadMovimiento($cantidadAnterior, $linea['cantidad'], $tipo);
                $existencia->cantidad = $cantidadNueva;
                $existencia->actualizado_en = now();
                $existencia->save();

                $movimiento = MovimientoInventario::query()->create([
                    'id_producto' => $producto->id_producto,
                    'id_almacen' => $almacen->id_almacen,
                    'id_usuario' => $usuario->id_usuario,
                    'tipo' => $tipo->value,
                    'cantidad' => $linea['cantidad'],
                    'costo_unitario' => $linea['costo_unitario'] ?? $producto->costo_referencial,
                    'referencia_tipo' => $referenciaTipo,
                    'referencia_id' => $referenciaId,
                    'motivo' => $motivo,
                ]);

                $auditoria = BitacoraAuditoria::query()->create([
                    'id_usuario' => $usuario->id_usuario,
                    'id_sucursal' => $almacen->id_sucursal,
                    'tabla_afectada' => 'inventario_existencias',
                    'id_registro' => $existencia->id_existencia,
                    'accion' => $tipo->value,
                    'detalle' => json_encode([
                        'id_producto' => $producto->id_producto,
                        'id_almacen' => $almacen->id_almacen,
                        'cantidad_anterior' => $cantidadAnterior,
                        'cantidad_movimiento' => $linea['cantidad'],
                        'cantidad_nueva' => $cantidadNueva,
                        'referencia_tipo' => $referenciaTipo,
                        'referencia_id' => $referenciaId,
                        'motivo' => $motivo,
                        'id_movimiento' => $movimiento->id_movimiento,
                    ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                    'direccion_ip' => $direccionIp,
                ]);

                $resultados[] = [
                    'existencia' => $existencia->load(['producto', 'almacen']),
                    'movimiento' => $movimiento->load(['producto', 'almacen']),
                    'auditoria' => $auditoria,
                ];
            }

            return $resultados;
        }, 3);
    }

    public static function calcularNuevaCantidad(
        string $actual,
        string $cantidad,
        TipoAjusteInventario $tipo,
    ): string {
        $actualNormalizado = self::normalizarCantidad($actual, true);
        $cantidadNormalizada = self::normalizarCantidad($cantidad);

        $nuevaCantidad = match ($tipo) {
            TipoAjusteInventario::ENTRADA => bcadd($actualNormalizado, $cantidadNormalizada, 3),
            TipoAjusteInventario::SALIDA => bcsub($actualNormalizado, $cantidadNormalizada, 3),
        };

        if (bccomp($nuevaCantidad, '0', 3) < 0) {
            throw new DomainException('El ajuste dejaría el inventario con stock negativo.');
        }

        return self::normalizarCantidad($nuevaCantidad, true);
    }

    public static function calcularCantidadMovimiento(
        string $actual,
        string $cantidad,
        TipoMovimientoInventario $tipo,
    ): string {
        $actualNormalizado = self::normalizarCantidad($actual, true);
        $cantidadNormalizada = self::normalizarCantidad($cantidad);

        $nuevaCantidad = $tipo->esEntrada()
            ? bcadd($actualNormalizado, $cantidadNormalizada, 3)
            : bcsub($actualNormalizado, $cantidadNormalizada, 3);

        if (bccomp($nuevaCantidad, '0', 3) < 0) {
            throw new DomainException('La operación dejaría el inventario con stock negativo.');
        }

        return self::normalizarCantidad($nuevaCantidad, true);
    }

    public static function stockMinimoEfectivo(string $stockMinimoAlmacen, string $stockMinimoGeneral): string
    {
        $minimoAlmacen = self::normalizarCantidad($stockMinimoAlmacen, true);
        $minimoGeneral = self::normalizarCantidad($stockMinimoGeneral, true);

        return bccomp($minimoAlmacen, '0', 3) > 0 ? $minimoAlmacen : $minimoGeneral;
    }

    public function resolverSucursal(Usuario $usuario, ?int $solicitada): ?int
    {
        return (new SucursalScopeService)->resolver($usuario, $solicitada, true);
    }

    private function assertPuedeAjustar(Usuario $usuario): void
    {
        (new SucursalScopeService)->resolver($usuario, null, false);
    }

    private function validarAlmacenFiltro(Usuario $usuario, mixed $idAlmacen, ?int $idSucursal): void
    {
        if ($idAlmacen === null) {
            return;
        }

        $almacen = Almacen::query()->findOrFail($idAlmacen);
        $this->autorizarAlmacen($usuario, $almacen, $idSucursal);
    }

    private function autorizarAlmacen(Usuario $usuario, Almacen $almacen, ?int $idSucursalSolicitada): void
    {
        $idSucursalAutorizada = $this->resolverSucursal($usuario, $idSucursalSolicitada);

        if ($idSucursalAutorizada !== null && (int) $almacen->id_sucursal !== $idSucursalAutorizada) {
            throw new AuthorizationException('El almacén no pertenece a una sucursal autorizada.');
        }
    }

    private static function normalizarCantidad(string $cantidad, bool $permitirCero = false): string
    {
        if (! preg_match('/^\d+(?:\.\d{1,3})?$/', $cantidad)) {
            throw new DomainException('La cantidad debe ser un decimal positivo con hasta tres decimales.');
        }

        $parteEntera = ltrim(explode('.', $cantidad)[0], '0');
        if (strlen($parteEntera) > 9) {
            throw new DomainException('La cantidad supera el máximo permitido.');
        }

        $normalizada = bcadd($cantidad, '0', 3);

        if (! $permitirCero && bccomp($normalizada, '0', 3) <= 0) {
            throw new DomainException('La cantidad debe ser mayor que cero.');
        }

        return $normalizada;
    }
}
