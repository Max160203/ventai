<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AuthLoginRequest;
use App\Http\Resources\UsuarioAuthResource;
use App\Models\Usuario;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{
    public function login(AuthLoginRequest $request): JsonResponse
    {
        $usuario = Usuario::with(['rol.permisos', 'sucursal'])
            ->where('usuario', $request->string('usuario')->toString())
            ->first();

        if (! $usuario || ! Hash::check($request->string('password')->toString(), $usuario->password_hash)) {
            return response()->json(['mensaje' => 'Credenciales incorrectas'], 401);
        }

        if ($usuario->estado !== 'ACTIVO') {
            return response()->json(['mensaje' => 'El usuario está inactivo'], 403);
        }

        $usuario->ultimo_acceso = now();
        $usuario->save();

        $token = JWTAuth::fromUser($usuario);

        return response()->json([
            'token' => $token,
            'token_type' => 'bearer',
            'usuario' => (new UsuarioAuthResource($usuario))->resolve(),
        ]);
    }

    public function me(): UsuarioAuthResource
    {
        $usuario = Usuario::with(['rol.permisos', 'sucursal'])
            ->findOrFail(auth('api')->id());

        return new UsuarioAuthResource($usuario);
    }

    public function logout(): JsonResponse
    {
        JWTAuth::invalidate(JWTAuth::getToken());

        return response()->json(['mensaje' => 'Sesión cerrada']);
    }
}
