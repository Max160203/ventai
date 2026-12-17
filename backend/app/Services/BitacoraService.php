<?php

namespace App\Services;

use App\Models\BitacoraAuditoria;
use App\Models\Usuario;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class BitacoraService
{
    public function __construct(private readonly SucursalScopeService $sucursales) {}

    public function listar(Usuario $usuario, array $filtros): LengthAwarePaginator
    {
        $idSucursal = $this->sucursales->resolver(
            $usuario,
            isset($filtros['id_sucursal']) ? (int) $filtros['id_sucursal'] : null,
            true,
        );

        return BitacoraAuditoria::query()
            ->with(['usuario', 'sucursal'])
            ->when($idSucursal !== null, fn ($consulta) => $consulta->where('id_sucursal', $idSucursal))
            ->when(isset($filtros['id_usuario']), fn ($consulta) => $consulta->where('id_usuario', $filtros['id_usuario']))
            ->when(isset($filtros['tabla_afectada']), fn ($consulta) => $consulta->where('tabla_afectada', $filtros['tabla_afectada']))
            ->when(isset($filtros['accion']), fn ($consulta) => $consulta->where('accion', $filtros['accion']))
            ->when(isset($filtros['desde']), fn ($consulta) => $consulta->whereDate('fecha', '>=', $filtros['desde']))
            ->when(isset($filtros['hasta']), fn ($consulta) => $consulta->whereDate('fecha', '<=', $filtros['hasta']))
            ->orderByDesc('fecha')
            ->orderByDesc('id_auditoria')
            ->paginate((int) ($filtros['por_pagina'] ?? 25))
            ->withQueryString();
    }
}
