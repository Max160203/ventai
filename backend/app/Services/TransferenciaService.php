<?php

namespace App\Services;

use App\Enums\EstadoTransferencia;
use App\Enums\TipoMovimientoInventario;
use App\Models\Almacen;
use App\Models\BitacoraAuditoria;
use App\Models\DetalleTransferencia;
use App\Models\Producto;
use App\Models\Sucursal;
use App\Models\Transferencia;
use App\Models\Usuario;
use App\Support\DecimalMoney;
use App\Support\TransferenciaReglas;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TransferenciaService
{
    public function __construct(
        private readonly InventarioService $inventario,
        private readonly SucursalScopeService $sucursales,
    ) {}

    public function opciones(Usuario $usuario): array
    {
        $idSucursalOrigen = $this->sucursales->resolver($usuario, null, false);

        return [
            'sucursales' => Sucursal::query()
                ->where('estado', 'ACTIVA')
                ->orderBy('nombre')
                ->get(['id_sucursal', 'codigo', 'nombre']),
            'almacenes_origen' => Almacen::query()
                ->where('estado', 'ACTIVO')
                ->when($idSucursalOrigen !== null, fn (Builder $consulta) => $consulta->where('id_sucursal', $idSucursalOrigen))
                ->orderBy('nombre')
                ->get(['id_almacen', 'id_sucursal', 'codigo', 'nombre']),
            'almacenes_destino' => Almacen::query()
                ->where('estado', 'ACTIVO')
                ->orderBy('nombre')
                ->get(['id_almacen', 'id_sucursal', 'codigo', 'nombre']),
            'productos' => Producto::query()
                ->where('estado', 'ACTIVO')
                ->orderBy('nombre')
                ->get(['id_producto', 'codigo', 'nombre', 'unidad_medida']),
        ];
    }

    public function listar(Usuario $usuario, array $filtros): LengthAwarePaginator
    {
        $idSucursalFiltro = isset($filtros['id_sucursal']) ? (int) $filtros['id_sucursal'] : null;
        $idSucursalUsuario = $this->sucursales->resolver($usuario, $idSucursalFiltro, true);

        return $this->consultaVisible($idSucursalUsuario)
            ->with(['sucursalOrigen', 'sucursalDestino', 'almacenOrigen', 'almacenDestino'])
            ->when(isset($filtros['estado']), fn (Builder $consulta) => $consulta->where('estado', $filtros['estado']))
            ->when(isset($filtros['desde']), fn (Builder $consulta) => $consulta->whereDate('fecha_solicitud', '>=', $filtros['desde']))
            ->when(isset($filtros['hasta']), fn (Builder $consulta) => $consulta->whereDate('fecha_solicitud', '<=', $filtros['hasta']))
            ->when(isset($filtros['buscar']), function (Builder $consulta) use ($filtros): void {
                $buscar = $filtros['buscar'];
                $consulta->where('codigo', 'ilike', "%{$buscar}%");
            })
            ->orderByDesc('fecha_solicitud')
            ->orderByDesc('id_transferencia')
            ->paginate((int) ($filtros['por_pagina'] ?? 20))
            ->withQueryString();
    }

    public function obtener(Usuario $usuario, int $idTransferencia): Transferencia
    {
        $idSucursalUsuario = $this->sucursales->resolver($usuario, null, true);

        return $this->consultaVisible($idSucursalUsuario)
            ->with($this->relacionesCompletas())
            ->whereKey($idTransferencia)
            ->firstOrFail();
    }

    public function solicitar(Usuario $usuario, array $datos, ?string $direccionIp): Transferencia
    {
        $idSucursalOrigen = (int) $datos['id_sucursal_origen'];
        $idSucursalDestino = (int) $datos['id_sucursal_destino'];

        $this->sucursales->validarRegistro($usuario, $idSucursalOrigen, false);

        if ($idSucursalOrigen === $idSucursalDestino) {
            throw new DomainException('El origen y el destino deben ser sucursales distintas.');
        }

        return DB::transaction(function () use ($usuario, $datos, $direccionIp, $idSucursalOrigen, $idSucursalDestino): Transferencia {
            $sucursales = $this->bloquearSucursales([$idSucursalOrigen, $idSucursalDestino]);
            $almacenes = $this->bloquearAlmacenes([
                (int) $datos['id_almacen_origen'],
                (int) $datos['id_almacen_destino'],
            ]);

            $almacenOrigen = $almacenes->get((int) $datos['id_almacen_origen']);
            $almacenDestino = $almacenes->get((int) $datos['id_almacen_destino']);

            if ((int) $almacenOrigen->id_sucursal !== $idSucursalOrigen
                || (int) $almacenDestino->id_sucursal !== $idSucursalDestino) {
                throw new AuthorizationException('Cada almacén debe pertenecer a la sucursal indicada.');
            }

            if ($almacenOrigen->estado !== 'ACTIVO' || $almacenDestino->estado !== 'ACTIVO') {
                throw new DomainException('Los almacenes de origen y destino deben estar activos.');
            }

            $lineas = $this->prepararLineasSolicitud($datos['items']);
            $productos = Producto::query()
                ->whereIn('id_producto', array_column($lineas, 'id_producto'))
                ->orderBy('id_producto')
                ->lockForUpdate()
                ->get()
                ->keyBy('id_producto');

            if ($productos->count() !== count($lineas)) {
                throw new DomainException('Uno o más productos ya no están disponibles.');
            }

            foreach ($productos as $producto) {
                if ($producto->estado !== 'ACTIVO') {
                    throw new DomainException('No se puede solicitar un producto inactivo.');
                }
            }

            $transferencia = Transferencia::query()->create([
                'codigo' => 'TRF-PEND-'.Str::upper(bin2hex(random_bytes(5))),
                'id_sucursal_origen' => $sucursales->get($idSucursalOrigen)->id_sucursal,
                'id_sucursal_destino' => $sucursales->get($idSucursalDestino)->id_sucursal,
                'id_almacen_origen' => $almacenOrigen->id_almacen,
                'id_almacen_destino' => $almacenDestino->id_almacen,
                'id_usuario_solicita' => $usuario->id_usuario,
                'id_usuario_autoriza' => null,
                'fecha_solicitud' => now(),
                'fecha_envio' => null,
                'fecha_recepcion' => null,
                'estado' => EstadoTransferencia::SOLICITADA->value,
                'observacion' => $datos['observacion'] ?? '',
            ]);

            $transferencia->codigo = sprintf('TRF-%s-%06d', $transferencia->fecha_solicitud->format('Ymd'), $transferencia->id_transferencia);
            $transferencia->save();

            foreach ($lineas as $linea) {
                DetalleTransferencia::query()->create([
                    'id_transferencia' => $transferencia->id_transferencia,
                    'id_producto' => $linea['id_producto'],
                    'cantidad_solicitada' => $linea['cantidad_solicitada'],
                    'cantidad_enviada' => '0.000',
                    'cantidad_recibida' => '0.000',
                    'observacion' => '',
                ]);
            }

            $this->registrarAuditoria($usuario, $idSucursalOrigen, $transferencia, 'SOLICITAR_TRANSFERENCIA', [
                'codigo' => $transferencia->codigo,
                'id_sucursal_destino' => $idSucursalDestino,
                'items' => $lineas,
                'observacion' => $datos['observacion'] ?? null,
            ], $direccionIp);

            return $this->consultaVisible($idSucursalOrigen)
                ->with($this->relacionesCompletas())
                ->whereKey($transferencia->id_transferencia)
                ->firstOrFail();
        }, 3);
    }

    public function autorizar(Usuario $usuario, int $idTransferencia, ?string $observacion, ?string $direccionIp): Transferencia
    {
        return $this->cambiarEstado(
            $usuario,
            $idTransferencia,
            EstadoTransferencia::SOLICITADA,
            EstadoTransferencia::AUTORIZADA,
            fn (Transferencia $transferencia): int => (int) $transferencia->id_sucursal_destino,
            'AUTORIZAR_TRANSFERENCIA',
            $observacion,
            $direccionIp,
            function (Transferencia $transferencia) use ($usuario): void {
                $transferencia->id_usuario_autoriza = $usuario->id_usuario;
            },
        );
    }

    public function rechazar(Usuario $usuario, int $idTransferencia, ?string $observacion, ?string $direccionIp): Transferencia
    {
        return $this->cambiarEstado(
            $usuario,
            $idTransferencia,
            EstadoTransferencia::SOLICITADA,
            EstadoTransferencia::RECHAZADA,
            fn (Transferencia $transferencia): int => (int) $transferencia->id_sucursal_destino,
            'RECHAZAR_TRANSFERENCIA',
            $observacion,
            $direccionIp,
        );
    }

    public function cancelar(Usuario $usuario, int $idTransferencia, ?string $observacion, ?string $direccionIp): Transferencia
    {
        $idSucursalUsuario = $this->sucursales->resolver($usuario, null, false);

        return DB::transaction(function () use ($usuario, $idTransferencia, $idSucursalUsuario, $observacion, $direccionIp): Transferencia {
            $transferencia = $this->consultaVisible($idSucursalUsuario)
                ->whereKey($idTransferencia)
                ->lockForUpdate()
                ->firstOrFail();

            $this->sucursales->validarRegistro($usuario, (int) $transferencia->id_sucursal_origen, false);

            if (! in_array($transferencia->estado, [
                EstadoTransferencia::SOLICITADA->value,
                EstadoTransferencia::AUTORIZADA->value,
            ], true)) {
                throw new DomainException('Solo se pueden cancelar transferencias solicitadas o autorizadas.');
            }

            $transferencia->estado = EstadoTransferencia::CANCELADA->value;
            $transferencia->save();
            $this->registrarAuditoria($usuario, $transferencia->id_sucursal_origen, $transferencia, 'CANCELAR_TRANSFERENCIA', [
                'observacion' => $observacion,
            ], $direccionIp);

            return $this->consultaVisible($transferencia->id_sucursal_origen)
                ->with($this->relacionesCompletas())
                ->whereKey($transferencia->id_transferencia)
                ->firstOrFail();
        }, 3);
    }

    public function despachar(Usuario $usuario, int $idTransferencia, array $datos, ?string $direccionIp): Transferencia
    {
        $idSucursalUsuario = $this->sucursales->resolver($usuario, null, false);

        return DB::transaction(function () use ($usuario, $idTransferencia, $datos, $direccionIp, $idSucursalUsuario): Transferencia {
            $transferencia = $this->consultaVisible($idSucursalUsuario)
                ->whereKey($idTransferencia)
                ->lockForUpdate()
                ->firstOrFail();

            $this->sucursales->validarRegistro($usuario, (int) $transferencia->id_sucursal_origen, false);

            if ($transferencia->estado !== EstadoTransferencia::AUTORIZADA->value) {
                throw new DomainException('Solo se pueden despachar transferencias autorizadas.');
            }

            $detalles = $this->bloquearDetalles($transferencia);
            $cantidades = $this->mapearLineasAccion($datos['items'], 'cantidad_enviada');
            $this->validarDetallesCompletos($detalles, $cantidades);
            $lineasInventario = [];
            $totalEnviado = '0.000';

            foreach ($detalles as $detalle) {
                $cantidadEnviada = TransferenciaReglas::validarCantidadEnviada(
                    (string) $detalle->cantidad_solicitada,
                    $cantidades[$detalle->id_detalle_transferencia]['cantidad'],
                );
                $detalle->cantidad_enviada = $cantidadEnviada;
                $detalle->save();

                if (bccomp($cantidadEnviada, '0', 3) > 0) {
                    $lineasInventario[] = [
                        'id_producto' => $detalle->id_producto,
                        'cantidad' => $cantidadEnviada,
                    ];
                    $totalEnviado = bcadd($totalEnviado, $cantidadEnviada, 3);
                }
            }

            if (bccomp($totalEnviado, '0', 3) <= 0) {
                throw new DomainException('El despacho debe incluir al menos una cantidad mayor que cero.');
            }

            $this->inventario->registrarOperacion(
                $usuario,
                $transferencia->id_almacen_origen,
                $lineasInventario,
                TipoMovimientoInventario::SALIDA_TRANSFERENCIA,
                'TRANSFERENCIA',
                $transferencia->id_transferencia,
                'Despacho de transferencia '.$transferencia->codigo,
                $transferencia->id_sucursal_origen,
                $direccionIp,
            );

            $transferencia->estado = EstadoTransferencia::ENVIADA->value;
            $transferencia->fecha_envio = now();
            $transferencia->save();
            $this->registrarAuditoria($usuario, $transferencia->id_sucursal_origen, $transferencia, 'DESPACHAR_TRANSFERENCIA', [
                'items' => $detalles->map(fn (DetalleTransferencia $detalle) => [
                    'id_detalle_transferencia' => $detalle->id_detalle_transferencia,
                    'cantidad_enviada' => $detalle->cantidad_enviada,
                ]),
                'observacion' => $datos['observacion'] ?? null,
            ], $direccionIp);

            return $this->consultaVisible($transferencia->id_sucursal_origen)
                ->with($this->relacionesCompletas())
                ->whereKey($transferencia->id_transferencia)
                ->firstOrFail();
        }, 3);
    }

    public function recibir(Usuario $usuario, int $idTransferencia, array $datos, ?string $direccionIp): Transferencia
    {
        $idSucursalUsuario = $this->sucursales->resolver($usuario, null, false);

        return DB::transaction(function () use ($usuario, $idTransferencia, $datos, $direccionIp, $idSucursalUsuario): Transferencia {
            $transferencia = $this->consultaVisible($idSucursalUsuario)
                ->whereKey($idTransferencia)
                ->lockForUpdate()
                ->firstOrFail();

            $this->sucursales->validarRegistro($usuario, (int) $transferencia->id_sucursal_destino, false);

            if ($transferencia->estado !== EstadoTransferencia::ENVIADA->value) {
                throw new DomainException('Solo se pueden recibir transferencias enviadas.');
            }

            $detalles = $this->bloquearDetalles($transferencia);
            $cantidades = $this->mapearLineasAccion($datos['items'], 'cantidad_recibida');
            $this->validarDetallesCompletos($detalles, $cantidades);
            $lineasInventario = [];
            $auditoriaRecepcion = [];

            foreach ($detalles as $detalle) {
                $entrada = $cantidades[$detalle->id_detalle_transferencia];
                $observacionLinea = $entrada['observacion'] ?? null;
                $observacionEfectiva = $observacionLinea ?: ($datos['observacion'] ?? null);
                $cantidadRecibida = TransferenciaReglas::validarCantidadRecibida(
                    (string) $detalle->cantidad_enviada,
                    $entrada['cantidad'],
                    $observacionEfectiva,
                );

                $detalle->cantidad_recibida = $cantidadRecibida;
                if (bccomp((string) $detalle->cantidad_enviada, $cantidadRecibida, 3) !== 0) {
                    $detalle->observacion = $observacionEfectiva;
                } elseif ($observacionLinea !== null) {
                    $detalle->observacion = $observacionLinea;
                }
                $detalle->save();

                if (bccomp($cantidadRecibida, '0', 3) > 0) {
                    $lineasInventario[] = [
                        'id_producto' => $detalle->id_producto,
                        'cantidad' => $cantidadRecibida,
                    ];
                }

                $auditoriaRecepcion[] = [
                    'id_detalle_transferencia' => $detalle->id_detalle_transferencia,
                    'cantidad_enviada' => (string) $detalle->cantidad_enviada,
                    'cantidad_recibida' => $cantidadRecibida,
                    'observacion' => $detalle->observacion,
                ];
            }

            if ($lineasInventario !== []) {
                $this->inventario->registrarOperacion(
                    $usuario,
                    $transferencia->id_almacen_destino,
                    $lineasInventario,
                    TipoMovimientoInventario::ENTRADA_TRANSFERENCIA,
                    'TRANSFERENCIA',
                    $transferencia->id_transferencia,
                    'Recepción de transferencia '.$transferencia->codigo,
                    $transferencia->id_sucursal_destino,
                    $direccionIp,
                );
            }

            $transferencia->estado = EstadoTransferencia::RECIBIDA->value;
            $transferencia->fecha_recepcion = now();
            $transferencia->save();
            $this->registrarAuditoria($usuario, $transferencia->id_sucursal_destino, $transferencia, 'RECIBIR_TRANSFERENCIA', [
                'items' => $auditoriaRecepcion,
                'observacion' => $datos['observacion'] ?? null,
            ], $direccionIp);

            return $this->consultaVisible($transferencia->id_sucursal_destino)
                ->with($this->relacionesCompletas())
                ->whereKey($transferencia->id_transferencia)
                ->firstOrFail();
        }, 3);
    }

    private function cambiarEstado(
        Usuario $usuario,
        int $idTransferencia,
        EstadoTransferencia $estadoEsperado,
        EstadoTransferencia $estadoNuevo,
        callable $resolverSucursal,
        string $accion,
        ?string $observacion,
        ?string $direccionIp,
        ?callable $antesDeGuardar = null,
    ): Transferencia {
        $idSucursalUsuario = $this->sucursales->resolver($usuario, null, false);

        return DB::transaction(function () use (
            $usuario,
            $idTransferencia,
            $idSucursalUsuario,
            $estadoEsperado,
            $estadoNuevo,
            $resolverSucursal,
            $accion,
            $observacion,
            $direccionIp,
            $antesDeGuardar,
        ): Transferencia {
            $transferencia = $this->consultaVisible($idSucursalUsuario)
                ->whereKey($idTransferencia)
                ->lockForUpdate()
                ->firstOrFail();
            $idSucursalObjetivo = $resolverSucursal($transferencia);
            $this->sucursales->validarRegistro($usuario, $idSucursalObjetivo, false);

            if ($transferencia->estado !== $estadoEsperado->value) {
                throw new DomainException("La transferencia debe estar en estado {$estadoEsperado->value}.");
            }

            if ($antesDeGuardar !== null) {
                $antesDeGuardar($transferencia);
            }

            $transferencia->estado = $estadoNuevo->value;
            $transferencia->save();
            $this->registrarAuditoria($usuario, $idSucursalObjetivo, $transferencia, $accion, [
                'estado_anterior' => $estadoEsperado->value,
                'estado_nuevo' => $estadoNuevo->value,
                'observacion' => $observacion,
            ], $direccionIp);

            return $this->consultaVisible($idSucursalObjetivo)
                ->with($this->relacionesCompletas())
                ->whereKey($transferencia->id_transferencia)
                ->firstOrFail();
        }, 3);
    }

    private function consultaVisible(?int $idSucursal): Builder
    {
        return Transferencia::query()->when($idSucursal !== null, function (Builder $consulta) use ($idSucursal): void {
            $consulta->where(function (Builder $consulta) use ($idSucursal): void {
                $consulta->where('id_sucursal_origen', $idSucursal)
                    ->orWhere('id_sucursal_destino', $idSucursal);
            });
        });
    }

    private function relacionesCompletas(): array
    {
        return [
            'sucursalOrigen',
            'sucursalDestino',
            'almacenOrigen',
            'almacenDestino',
            'solicitante',
            'autorizador',
            'detalle.producto',
        ];
    }

    private function bloquearSucursales(array $ids): Collection
    {
        sort($ids, SORT_NUMERIC);
        $sucursales = Sucursal::query()
            ->whereIn('id_sucursal', $ids)
            ->orderBy('id_sucursal')
            ->lockForUpdate()
            ->get()
            ->keyBy('id_sucursal');

        if ($sucursales->count() !== count(array_unique($ids))) {
            throw new DomainException('Una o más sucursales no existen.');
        }

        foreach ($sucursales as $sucursal) {
            if ($sucursal->estado !== 'ACTIVA') {
                throw new DomainException('Las sucursales de origen y destino deben estar activas.');
            }
        }

        return $sucursales;
    }

    private function bloquearAlmacenes(array $ids): Collection
    {
        sort($ids, SORT_NUMERIC);
        $almacenes = Almacen::query()
            ->whereIn('id_almacen', $ids)
            ->orderBy('id_almacen')
            ->lockForUpdate()
            ->get()
            ->keyBy('id_almacen');

        if ($almacenes->count() !== count(array_unique($ids))) {
            throw new DomainException('Uno o más almacenes no existen.');
        }

        return $almacenes;
    }

    private function bloquearDetalles(Transferencia $transferencia): Collection
    {
        return DetalleTransferencia::query()
            ->where('id_transferencia', $transferencia->id_transferencia)
            ->orderBy('id_detalle_transferencia')
            ->lockForUpdate()
            ->get();
    }

    private function prepararLineasSolicitud(array $lineas): array
    {
        return array_map(fn (array $linea) => [
            'id_producto' => (int) $linea['id_producto'],
            'cantidad_solicitada' => DecimalMoney::normalizarCantidad((string) $linea['cantidad_solicitada']),
        ], $lineas);
    }

    private function mapearLineasAccion(array $lineas, string $campoCantidad): array
    {
        $mapa = [];
        foreach ($lineas as $linea) {
            $idDetalle = (int) $linea['id_detalle_transferencia'];
            $mapa[$idDetalle] = [
                'cantidad' => (string) $linea[$campoCantidad],
                'observacion' => $linea['observacion'] ?? null,
            ];
        }

        return $mapa;
    }

    private function validarDetallesCompletos(Collection $detalles, array $cantidades): void
    {
        $idsDetalles = $detalles->pluck('id_detalle_transferencia')->map(fn ($id) => (int) $id)->all();
        $idsRecibidos = array_map('intval', array_keys($cantidades));
        sort($idsDetalles, SORT_NUMERIC);
        sort($idsRecibidos, SORT_NUMERIC);

        if ($idsDetalles !== $idsRecibidos) {
            throw new DomainException('Incluye exactamente todas las líneas de la transferencia.');
        }
    }

    private function registrarAuditoria(
        Usuario $usuario,
        int $idSucursal,
        Transferencia $transferencia,
        string $accion,
        array $detalle,
        ?string $direccionIp,
    ): void {
        BitacoraAuditoria::query()->create([
            'id_usuario' => $usuario->id_usuario,
            'id_sucursal' => $idSucursal,
            'tabla_afectada' => 'transferencias',
            'id_registro' => $transferencia->id_transferencia,
            'accion' => $accion,
            'detalle' => json_encode($detalle, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'direccion_ip' => $direccionIp,
        ]);
    }
}
