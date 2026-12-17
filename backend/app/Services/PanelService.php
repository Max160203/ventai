<?php

namespace App\Services;

use App\Enums\EstadoAlertaInventario;
use App\Enums\EstadoTransferencia;
use App\Enums\TipoAlertaInventario;
use App\Models\AlertaInventario;
use App\Models\Sucursal;
use App\Models\Usuario;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class PanelService
{
    public function __construct(private readonly SucursalScopeService $sucursales) {}

    public function resumen(Usuario $usuario, ?int $idSucursalSolicitada): array
    {
        $idSucursal = $this->sucursales->resolver($usuario, $idSucursalSolicitada, true);
        $ahora = CarbonImmutable::now(config('app.timezone'));
        $inicioHoy = $ahora->startOfDay();
        $finHoy = $inicioHoy->addDay();

        $ventasHoy = DB::table('ventas')
            ->where('estado', 'CONFIRMADA')
            ->where('fecha', '>=', $inicioHoy)
            ->where('fecha', '<', $finHoy)
            ->when($idSucursal !== null, fn ($consulta) => $consulta->where('id_sucursal', $idSucursal));

        $ventasPorDia = DB::table('ventas')
            ->where('estado', 'CONFIRMADA')
            ->where('fecha', '>=', $ahora->subDays(6)->startOfDay())
            ->where('fecha', '<', $finHoy)
            ->when($idSucursal !== null, fn ($consulta) => $consulta->where('id_sucursal', $idSucursal))
            ->selectRaw('DATE(fecha) as dia')
            ->selectRaw('SUM(total) as total_bs')
            ->groupByRaw('DATE(fecha)')
            ->get()
            ->keyBy('dia');

        $dias = [];
        for ($desplazamiento = 6; $desplazamiento >= 0; $desplazamiento--) {
            $dia = $ahora->subDays($desplazamiento)->toDateString();
            $dias[] = [
                'fecha' => $dia,
                'total_bs' => (string) ($ventasPorDia->get($dia)?->total_bs ?? '0.00'),
            ];
        }

        $transferenciasPendientes = DB::table('transferencias')
            ->whereIn('estado', [
                EstadoTransferencia::SOLICITADA->value,
                EstadoTransferencia::AUTORIZADA->value,
                EstadoTransferencia::ENVIADA->value,
            ])
            ->when($idSucursal !== null, function ($consulta) use ($idSucursal): void {
                $consulta->where(function ($consulta) use ($idSucursal): void {
                    $consulta->where('id_sucursal_origen', $idSucursal)
                        ->orWhere('id_sucursal_destino', $idSucursal);
                });
            })
            ->count();

        return [
            'id_sucursal' => $idSucursal,
            'sucursal' => $idSucursal === null ? 'Todas las sucursales' : Sucursal::query()->whereKey($idSucursal)->value('nombre'),
            'ventas_hoy' => [
                'cantidad' => (clone $ventasHoy)->count(),
                'total_bs' => (string) ((clone $ventasHoy)->sum('total') ?: '0.00'),
            ],
            'alertas_stock_minimo_pendientes' => AlertaInventario::query()
                ->where('tipo', TipoAlertaInventario::STOCK_MINIMO->value)
                ->where('estado', EstadoAlertaInventario::PENDIENTE->value)
                ->when($idSucursal !== null, fn ($consulta) => $consulta->where('id_sucursal', $idSucursal))
                ->count(),
            'transferencias_pendientes' => $transferenciasPendientes,
            'ventas_ultimos_7_dias' => $dias,
        ];
    }
}
