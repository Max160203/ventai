<?php

namespace App\Services;

use App\Models\Usuario;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

class ReportesService
{
    private const TIPOS = ['existencias', 'stock-bajo', 'ventas', 'compras', 'transferencias'];

    public function __construct(private readonly SucursalScopeService $sucursales) {}

    public function tipos(): array
    {
        return self::TIPOS;
    }

    public function consulta(Usuario $usuario, string $tipo, array $filtros): Builder
    {
        if (! in_array($tipo, self::TIPOS, true)) {
            throw new AuthorizationException('El tipo de reporte solicitado no está disponible.');
        }

        $idSucursal = $this->sucursales->resolver(
            $usuario,
            isset($filtros['id_sucursal']) ? (int) $filtros['id_sucursal'] : null,
            true,
        );

        return match ($tipo) {
            'existencias' => $this->consultaExistencias($idSucursal, false),
            'stock-bajo' => $this->consultaExistencias($idSucursal, true),
            'ventas' => $this->consultaVentas($idSucursal, $filtros),
            'compras' => $this->consultaCompras($idSucursal, $filtros),
            'transferencias' => $this->consultaTransferencias($idSucursal, $filtros),
        };
    }

    public function encabezados(string $tipo): array
    {
        return match ($tipo) {
            'existencias', 'stock-bajo' => [
                'id_sucursal', 'sucursal', 'id_almacen', 'almacen', 'id_producto',
                'codigo_producto', 'producto', 'unidad_medida', 'cantidad', 'stock_minimo_efectivo',
            ],
            'ventas' => [
                'id_sucursal', 'sucursal', 'fecha', 'id_usuario', 'vendedor', 'cantidad_ventas', 'total_bs',
            ],
            'compras' => [
                'id_sucursal', 'sucursal', 'id_proveedor', 'proveedor', 'cantidad_compras', 'total_bs',
            ],
            'transferencias' => [
                'id_transferencia', 'codigo', 'sucursal_origen', 'sucursal_destino',
                'fecha_solicitud', 'estado', 'fecha_envio', 'fecha_recepcion',
            ],
            default => throw new AuthorizationException('El tipo de reporte solicitado no está disponible.'),
        };
    }

    private function consultaExistencias(?int $idSucursal, bool $soloStockBajo): Builder
    {
        $consulta = DB::table('almacenes as a')
            ->join('sucursales as s', 's.id_sucursal', '=', 'a.id_sucursal')
            ->crossJoin('productos as p')
            ->leftJoin('inventario_existencias as ie', function (JoinClause $join): void {
                $join->on('ie.id_almacen', '=', 'a.id_almacen')
                    ->on('ie.id_producto', '=', 'p.id_producto');
            })
            ->where('a.estado', 'ACTIVO')
            ->where('s.estado', 'ACTIVA')
            ->where('p.estado', 'ACTIVO')
            ->when($idSucursal !== null, fn (Builder $builder) => $builder->where('a.id_sucursal', $idSucursal))
            ->select([
                's.id_sucursal',
                's.nombre as sucursal',
                'a.id_almacen',
                'a.nombre as almacen',
                'p.id_producto',
                'p.codigo as codigo_producto',
                'p.nombre as producto',
                'p.unidad_medida',
            ])
            ->selectRaw('COALESCE(ie.cantidad, 0)::numeric(12,3) as cantidad')
            ->selectRaw('CASE WHEN COALESCE(ie.stock_minimo, 0) > 0 THEN ie.stock_minimo ELSE p.stock_minimo_general END as stock_minimo_efectivo');

        if ($soloStockBajo) {
            $consulta->whereRaw(
                'COALESCE(ie.cantidad, 0) < CASE WHEN COALESCE(ie.stock_minimo, 0) > 0 THEN ie.stock_minimo ELSE p.stock_minimo_general END'
            );
        }

        return $consulta->orderBy('s.id_sucursal')->orderBy('a.id_almacen')->orderBy('p.nombre');
    }

    private function consultaVentas(?int $idSucursal, array $filtros): Builder
    {
        $consulta = DB::table('ventas as v')
            ->join('sucursales as s', 's.id_sucursal', '=', 'v.id_sucursal')
            ->join('usuarios as u', 'u.id_usuario', '=', 'v.id_usuario')
            ->where('v.estado', 'CONFIRMADA')
            ->when($idSucursal !== null, fn (Builder $builder) => $builder->where('v.id_sucursal', $idSucursal))
            ->when(isset($filtros['id_usuario']), fn (Builder $builder) => $builder->where('v.id_usuario', $filtros['id_usuario']))
            ->select([
                'v.id_sucursal',
                's.nombre as sucursal',
                'u.id_usuario',
            ])
            ->selectRaw('DATE(v.fecha) as fecha')
            ->selectRaw('CONCAT(u.nombres, \' \', u.apellidos) as vendedor')
            ->selectRaw('COUNT(v.id_venta) as cantidad_ventas')
            ->selectRaw('SUM(v.total) as total_bs');

        $this->aplicarPeriodo($consulta, 'v.fecha', $filtros);

        return $consulta
            ->groupBy('v.id_sucursal', 's.nombre', 'u.id_usuario', 'u.nombres', 'u.apellidos')
            ->groupByRaw('DATE(v.fecha)')
            ->orderByRaw('DATE(v.fecha) DESC')
            ->orderBy('u.nombres');
    }

    private function consultaCompras(?int $idSucursal, array $filtros): Builder
    {
        $consulta = DB::table('compras as c')
            ->join('sucursales as s', 's.id_sucursal', '=', 'c.id_sucursal')
            ->join('proveedores as p', 'p.id_proveedor', '=', 'c.id_proveedor')
            ->where('c.estado', '!=', 'ANULADA')
            ->when($idSucursal !== null, fn (Builder $builder) => $builder->where('c.id_sucursal', $idSucursal))
            ->select([
                'c.id_sucursal',
                's.nombre as sucursal',
                'p.id_proveedor',
                'p.razon_social as proveedor',
            ])
            ->selectRaw('COUNT(c.id_compra) as cantidad_compras')
            ->selectRaw('SUM(c.total) as total_bs');

        $this->aplicarPeriodo($consulta, 'c.fecha', $filtros);

        return $consulta
            ->groupBy('c.id_sucursal', 's.nombre', 'p.id_proveedor', 'p.razon_social')
            ->orderBy('s.nombre')
            ->orderBy('p.razon_social');
    }

    private function consultaTransferencias(?int $idSucursal, array $filtros): Builder
    {
        $consulta = DB::table('transferencias as t')
            ->join('sucursales as so', 'so.id_sucursal', '=', 't.id_sucursal_origen')
            ->join('sucursales as sd', 'sd.id_sucursal', '=', 't.id_sucursal_destino')
            ->when($idSucursal !== null, function (Builder $builder) use ($idSucursal): void {
                $builder->where(function (Builder $builder) use ($idSucursal): void {
                    $builder->where('t.id_sucursal_origen', $idSucursal)
                        ->orWhere('t.id_sucursal_destino', $idSucursal);
                });
            })
            ->when(isset($filtros['estado']), fn (Builder $builder) => $builder->where('t.estado', $filtros['estado']))
            ->select([
                't.id_transferencia',
                't.codigo',
                'so.nombre as sucursal_origen',
                'sd.nombre as sucursal_destino',
                't.fecha_solicitud',
                't.estado',
                't.fecha_envio',
                't.fecha_recepcion',
            ]);

        $this->aplicarPeriodo($consulta, 't.fecha_solicitud', $filtros);

        return $consulta->orderByDesc('t.fecha_solicitud')->orderByDesc('t.id_transferencia');
    }

    private function aplicarPeriodo(Builder $consulta, string $columna, array $filtros): void
    {
        if (isset($filtros['desde'])) {
            $consulta->whereDate($columna, '>=', $filtros['desde']);
        }

        if (isset($filtros['hasta'])) {
            $consulta->whereDate($columna, '<=', $filtros['hasta']);
        }
    }
}
