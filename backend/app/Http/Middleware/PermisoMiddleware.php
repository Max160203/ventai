<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PermisoMiddleware
{
    public function handle(Request $request, Closure $next, string $permiso): Response
    {
        $usuario = auth('api')->user();

        if (! $usuario) {
            return response()->json(['mensaje' => 'No autenticado'], 401);
        }

        $permisoAsignado = $usuario->rol?->permisos()
            ->where('codigo', $permiso)
            ->exists();

        if (! $permisoAsignado) {
            return response()->json(['mensaje' => 'No autorizado'], 403);
        }

        return $next($request);
    }
}
