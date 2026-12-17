<?php

namespace App\Http\Middleware;

use App\Models\Almacen;
use App\Models\Sucursal;
use App\Models\Usuario;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AlcanceSucursalMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = auth('api')->user();

        if (! $usuario) {
            return response()->json(['mensaje' => 'No autenticado'], 401);
        }

        $nombreRol = $usuario->rol?->nombre;
        $soloLectura = in_array(strtoupper($request->method()), ['GET', 'HEAD', 'OPTIONS'], true);

        if (in_array($nombreRol, ['GERENTE', 'Gerente'], true) && ! $soloLectura) {
            return response()->json(['mensaje' => 'El rol GERENTE solo tiene acceso de consulta'], 403);
        }

        if ($nombreRol === 'AUDITOR') {
            return response()->json(['mensaje' => 'El rol AUDITOR no está habilitado'], 403);
        }

        if (in_array($nombreRol, ['ADMIN_GENERAL', 'Administrador'], true)) {
            return $next($request);
        }

        if ($usuario->id_sucursal === null) {
            return response()->json(['mensaje' => 'El usuario no tiene una sucursal asignada'], 403);
        }

        $camposSucursal = ['id_sucursal', 'id_sucursal_origen', 'id_sucursal_destino'];

        foreach ($camposSucursal as $campo) {
            $idSucursal = $request->input($campo);

            if ($request->exists($campo)
                && (! is_numeric($idSucursal) || (int) $idSucursal !== (int) $usuario->id_sucursal)) {
                return response()->json(['mensaje' => 'No puede operar fuera de su sucursal'], 403);
            }
        }

        $route = $request->route();

        if ($route !== null) {
            foreach ($route->parameters() as $parametro) {
                if (! $parametro instanceof Model) {
                    continue;
                }

                $atributos = $parametro->getAttributes();
                $tieneAlcanceSucursal = $parametro instanceof Sucursal
                    || $parametro instanceof Almacen
                    || $parametro instanceof Usuario
                    || array_key_exists('id_sucursal', $atributos);

                if (! $tieneAlcanceSucursal) {
                    continue;
                }

                $idSucursalRegistro = $parametro instanceof Sucursal
                    ? $parametro->getKey()
                    : $parametro->getAttribute('id_sucursal');

                if ($idSucursalRegistro === null
                    || (int) $idSucursalRegistro !== (int) $usuario->id_sucursal) {
                    return response()->json(['mensaje' => 'No puede acceder a registros de otra sucursal'], 403);
                }
            }

            $idSucursalRuta = $route->parameter('id_sucursal');

            if ($idSucursalRuta !== null
                && (! is_numeric($idSucursalRuta) || (int) $idSucursalRuta !== (int) $usuario->id_sucursal)) {
                return response()->json(['mensaje' => 'No puede operar fuera de su sucursal'], 403);
            }
        }

        return $next($request);
    }
}
