<?php

namespace App\Services;

use App\Models\Sucursal;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SucursalCatalogoService
{
    public function crear(array $datos): Sucursal
    {
        return DB::transaction(function () use ($datos): Sucursal {
            $activas = Sucursal::query()
                ->where('estado', 'ACTIVA')
                ->lockForUpdate()
                ->count();

            if (($datos['estado'] ?? 'ACTIVA') === 'ACTIVA' && $activas >= 5) {
                throw new InvalidArgumentException('No puede haber más de 5 sucursales activas.');
            }

            if (($datos['es_principal'] ?? false) && Sucursal::query()->where('estado', 'ACTIVA')->where('es_principal', true)->exists()) {
                throw new InvalidArgumentException('Ya existe una sucursal principal activa.');
            }

            return Sucursal::query()->create($datos);
        });
    }

    public function actualizar(Sucursal $sucursal, array $datos): Sucursal
    {
        return DB::transaction(function () use ($sucursal, $datos): Sucursal {
            $principal = (bool) ($datos['es_principal'] ?? $sucursal->es_principal);
            $estado = $datos['estado'] ?? $sucursal->estado;

            if ($principal && $estado === 'ACTIVA') {
                $otraPrincipal = Sucursal::query()
                    ->where('estado', 'ACTIVA')
                    ->where('es_principal', true)
                    ->whereKeyNot($sucursal->getKey())
                    ->lockForUpdate()
                    ->exists();

                if ($otraPrincipal) {
                    throw new InvalidArgumentException('Ya existe una sucursal principal activa.');
                }
            }

            if ($estado === 'ACTIVA' && $sucursal->estado !== 'ACTIVA') {
                $activas = Sucursal::query()->where('estado', 'ACTIVA')->lockForUpdate()->count();

                if ($activas >= 5) {
                    throw new InvalidArgumentException('No puede haber más de 5 sucursales activas.');
                }
            }

            $sucursal->update($datos);

            return $sucursal->refresh();
        });
    }
}
