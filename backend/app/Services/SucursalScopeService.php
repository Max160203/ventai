<?php

namespace App\Services;

use App\Models\Usuario;
use Illuminate\Auth\Access\AuthorizationException;

class SucursalScopeService
{
    public function esAdministradorGeneral(Usuario $usuario): bool
    {
        return in_array($usuario->rol?->nombre, ['ADMIN_GENERAL', 'Administrador'], true);
    }

    public function resolver(Usuario $usuario, ?int $idSucursalSolicitada, bool $soloLectura): ?int
    {
        if ($this->esAdministradorGeneral($usuario)) {
            return $idSucursalSolicitada;
        }

        if ($usuario->rol?->nombre === 'AUDITOR') {
            throw new AuthorizationException('El rol AUDITOR no está habilitado.');
        }

        if (in_array($usuario->rol?->nombre, ['GERENTE', 'Gerente'], true) && ! $soloLectura) {
            throw new AuthorizationException('El rol GERENTE solo tiene acceso de consulta.');
        }

        if (! $usuario->id_sucursal) {
            throw new AuthorizationException('El usuario no tiene una sucursal asignada.');
        }

        if ($idSucursalSolicitada !== null && $idSucursalSolicitada !== (int) $usuario->id_sucursal) {
            throw new AuthorizationException('No puede operar fuera de su sucursal.');
        }

        return (int) $usuario->id_sucursal;
    }

    public function validarRegistro(
        Usuario $usuario,
        int $idSucursalRegistro,
        bool $soloLectura,
    ): void {
        $idSucursal = $this->resolver($usuario, $idSucursalRegistro, $soloLectura);

        if ($idSucursal !== null && $idSucursal !== $idSucursalRegistro) {
            throw new AuthorizationException('El registro pertenece a otra sucursal.');
        }
    }
}
