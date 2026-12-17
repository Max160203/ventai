<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AjusteInventarioRequest;
use App\Http\Requests\InventarioConsultaRequest;
use App\Http\Resources\AlmacenResource;
use App\Http\Resources\InventarioExistenciaResource;
use App\Http\Resources\MovimientoInventarioResource;
use App\Http\Resources\ProductoResource;
use App\Http\Resources\SucursalResource;
use App\Models\Usuario;
use App\Services\InventarioService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;

class InventarioController extends Controller
{
    public function __construct(private readonly InventarioService $inventario) {}

    public function sucursales(InventarioConsultaRequest $request): AnonymousResourceCollection
    {
        return SucursalResource::collection(
            $this->inventario->sucursalesDisponibles(
                $this->usuarioAutenticado(),
                $request->validated('id_sucursal'),
            )
        );
    }

    public function almacenes(InventarioConsultaRequest $request): AnonymousResourceCollection
    {
        return AlmacenResource::collection(
            $this->inventario->almacenesDisponibles(
                $this->usuarioAutenticado(),
                $request->validated('id_sucursal'),
            )
        );
    }

    public function productos(): AnonymousResourceCollection
    {
        return ProductoResource::collection($this->inventario->productosDisponibles());
    }

    public function index(InventarioConsultaRequest $request): AnonymousResourceCollection
    {
        return InventarioExistenciaResource::collection(
            $this->inventario->listarExistencias($this->usuarioAutenticado(), $request->validated())
        );
    }

    public function movimientos(InventarioConsultaRequest $request): AnonymousResourceCollection
    {
        return MovimientoInventarioResource::collection(
            $this->inventario->listarMovimientos($this->usuarioAutenticado(), $request->validated())
        );
    }

    public function ajustar(AjusteInventarioRequest $request): JsonResponse
    {
        try {
            $resultado = $this->inventario->ajustar(
                $this->usuarioAutenticado(),
                $request->validated(),
                $request->ip(),
            );
        } catch (DomainException $exception) {
            throw ValidationException::withMessages(['cantidad' => $exception->getMessage()]);
        }

        return response()->json([
            'mensaje' => 'Ajuste de inventario registrado.',
            'existencia' => (new InventarioExistenciaResource($resultado['existencia']))->resolve(),
            'movimiento' => (new MovimientoInventarioResource($resultado['movimiento']))->resolve(),
            'id_auditoria' => $resultado['auditoria']->id_auditoria,
        ], 201);
    }

    private function usuarioAutenticado(): Usuario
    {
        return auth('api')->user();
    }
}
