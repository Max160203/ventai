<?php

namespace App\Services;

use App\Enums\EstadoAlertaInventario;
use App\Enums\TipoAlertaInventario;
use App\Models\AlertaInventario;
use App\Models\Sucursal;
use App\Models\Usuario;
use App\Support\DecimalMoney;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

class AlertasService
{
    public function __construct(private readonly SucursalScopeService $sucursales) {}

    public function listar(Usuario $usuario, array $filtros): LengthAwarePaginator
    {
        $idSucursal = $this->sucursales->resolver(
            $usuario,
            isset($filtros['id_sucursal']) ? (int) $filtros['id_sucursal'] : null,
            true,
        );

        return AlertaInventario::query()
            ->with(['sucursal', 'almacen', 'producto'])
            ->when($idSucursal !== null, fn ($query) => $query->where('id_sucursal', $idSucursal))
            ->when(isset($filtros['tipo']), fn ($query) => $query->where('tipo', $filtros['tipo']))
            ->when(isset($filtros['estado']), fn ($query) => $query->where('estado', $filtros['estado']))
            ->orderByRaw("CASE WHEN estado = 'PENDIENTE' THEN 0 ELSE 1 END")
            ->orderByDesc('fecha')
            ->orderByDesc('id_alerta')
            ->paginate((int) ($filtros['por_pagina'] ?? 20))
            ->withQueryString();
    }

    public function generar(): array
    {
        $resumen = ['creadas' => 0, 'actualizadas' => 0, 'atendidas' => 0];
        $diasBajaRotacion = max(1, (int) config('inventia.dias_baja_rotacion', 30));
        $fechaLimite = now()->subDays($diasBajaRotacion);

        $idsSucursales = Sucursal::query()
            ->where('estado', 'ACTIVA')
            ->orderBy('id_sucursal')
            ->pluck('id_sucursal');

        foreach ($idsSucursales as $idSucursal) {
            DB::transaction(function () use ($idSucursal, $fechaLimite, &$resumen): void {
                $sucursal = Sucursal::query()
                    ->whereKey($idSucursal)
                    ->lockForUpdate()
                    ->first();

                if (! $sucursal || $sucursal->estado !== 'ACTIVA') {
                    return;
                }

                $pendientes = AlertaInventario::query()
                    ->where('id_sucursal', $idSucursal)
                    ->where('estado', EstadoAlertaInventario::PENDIENTE->value)
                    ->whereIn('tipo', array_map(fn (TipoAlertaInventario $tipo) => $tipo->value, TipoAlertaInventario::cases()))
                    ->orderBy('id_alerta')
                    ->lockForUpdate()
                    ->get();

                $pendientesPorClave = [];
                foreach ($pendientes as $alerta) {
                    $clave = $this->clave($alerta->tipo, $alerta->id_almacen, $alerta->id_producto);
                    if (isset($pendientesPorClave[$clave])) {
                        $alerta->estado = EstadoAlertaInventario::ATENDIDA->value;
                        $alerta->save();
                        $resumen['atendidas']++;

                        continue;
                    }

                    $pendientesPorClave[$clave] = $alerta;
                }

                $activas = [];
                foreach ($this->consultaStock($idSucursal)->whereRaw(
                    'COALESCE(ie.cantidad, 0) < CASE WHEN COALESCE(ie.stock_minimo, 0) > 0 THEN ie.stock_minimo ELSE p.stock_minimo_general END'
                )->get() as $fila) {
                    $this->sincronizar(
                        $pendientesPorClave,
                        $activas,
                        $resumen,
                        $idSucursal,
                        $fila,
                        TipoAlertaInventario::STOCK_MINIMO,
                    );
                }

                foreach ($this->consultaStock($idSucursal)
                    ->whereRaw('COALESCE(ie.cantidad, 0) > 0')
                    ->whereNotExists(function (Builder $consulta) use ($fechaLimite): void {
                        $consulta->selectRaw('1')
                            ->from('detalle_ventas as dv')
                            ->join('ventas as v', 'v.id_venta', '=', 'dv.id_venta')
                            ->whereColumn('dv.id_producto', 'p.id_producto')
                            ->whereColumn('v.id_almacen', 'a.id_almacen')
                            ->where('v.estado', 'CONFIRMADA')
                            ->where('v.fecha', '>=', $fechaLimite);
                    })
                    ->get() as $fila) {
                    $this->sincronizar(
                        $pendientesPorClave,
                        $activas,
                        $resumen,
                        $idSucursal,
                        $fila,
                        TipoAlertaInventario::BAJA_ROTACION,
                    );
                }

                foreach ($pendientesPorClave as $clave => $alerta) {
                    if (isset($activas[$clave])) {
                        continue;
                    }

                    $alerta->estado = EstadoAlertaInventario::ATENDIDA->value;
                    $alerta->save();
                    $resumen['atendidas']++;
                }
            }, 3);
        }

        return $resumen;
    }

    private function consultaStock(int $idSucursal): Builder
    {
        return DB::table('almacenes as a')
            ->join('sucursales as s', 's.id_sucursal', '=', 'a.id_sucursal')
            ->crossJoin('productos as p')
            ->leftJoin('inventario_existencias as ie', function (JoinClause $join): void {
                $join->on('ie.id_almacen', '=', 'a.id_almacen')
                    ->on('ie.id_producto', '=', 'p.id_producto');
            })
            ->where('a.id_sucursal', $idSucursal)
            ->where('a.estado', 'ACTIVO')
            ->where('s.estado', 'ACTIVA')
            ->where('p.estado', 'ACTIVO')
            ->select([
                'a.id_sucursal',
                'a.id_almacen',
                'p.id_producto',
            ])
            ->selectRaw('COALESCE(ie.cantidad, 0)::numeric(12,3) as cantidad_actual')
            ->selectRaw('CASE WHEN COALESCE(ie.stock_minimo, 0) > 0 THEN ie.stock_minimo ELSE p.stock_minimo_general END as stock_minimo_efectivo');
    }

    private function sincronizar(
        array $pendientesPorClave,
        array &$activas,
        array &$resumen,
        int $idSucursal,
        object $fila,
        TipoAlertaInventario $tipo,
    ): void {
        $idAlmacen = (int) $fila->id_almacen;
        $idProducto = (int) $fila->id_producto;
        $clave = $this->clave($tipo->value, $idAlmacen, $idProducto);
        $activas[$clave] = true;
        $cantidad = DecimalMoney::normalizarCantidad((string) $fila->cantidad_actual);
        $minimo = DecimalMoney::normalizarCantidad((string) $fila->stock_minimo_efectivo);

        if (isset($pendientesPorClave[$clave])) {
            $alerta = $pendientesPorClave[$clave];
            if ((string) $alerta->cantidad_actual !== $cantidad || (string) $alerta->stock_minimo !== $minimo) {
                $alerta->cantidad_actual = $cantidad;
                $alerta->stock_minimo = $minimo;
                $alerta->save();
                $resumen['actualizadas']++;
            }

            return;
        }

        AlertaInventario::query()->create([
            'id_sucursal' => $idSucursal,
            'id_almacen' => $idAlmacen,
            'id_producto' => $idProducto,
            'tipo' => $tipo->value,
            'cantidad_actual' => $cantidad,
            'stock_minimo' => $minimo,
            'fecha' => now(),
            'estado' => EstadoAlertaInventario::PENDIENTE->value,
        ]);
        $resumen['creadas']++;
    }

    private function clave(string $tipo, int|string $idAlmacen, int|string $idProducto): string
    {
        return "{$tipo}:{$idAlmacen}:{$idProducto}";
    }
}
