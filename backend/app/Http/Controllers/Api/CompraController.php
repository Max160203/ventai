<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ComercialConsultaRequest;
use App\Http\Requests\CompraRequest;
use App\Http\Resources\CompraResource;
use App\Models\Comprobante;
use App\Models\Usuario;
use App\Services\OperacionComercialService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;

class CompraController extends Controller
{
    public function __construct(private readonly OperacionComercialService $operaciones) {}

    public function index(ComercialConsultaRequest $request): AnonymousResourceCollection
    {
        return CompraResource::collection(
            $this->operaciones->listarCompras($this->usuarioAutenticado(), $request->validated())
        );
    }

    public function store(CompraRequest $request): JsonResponse
    {
        try {
            $compra = $this->operaciones->crearCompra(
                $this->usuarioAutenticado(),
                $request->validated(),
                $request->ip(),
            );
        } catch (DomainException $exception) {
            throw ValidationException::withMessages(['compra' => $exception->getMessage()]);
        }

        return response()->json([
            'mensaje' => 'Compra registrada. El inventario cambiará al recibirla.',
            'data' => (new CompraResource($compra))->resolve(),
        ], 201);
    }

    public function show(int $compra): CompraResource
    {
        return new CompraResource($this->operaciones->obtenerCompra($this->usuarioAutenticado(), $compra));
    }

    public function recibir(int $compra, Request $request): JsonResponse
    {
        try {
            $recibida = $this->operaciones->recibirCompra(
                $this->usuarioAutenticado(),
                $compra,
                $request->ip(),
            );
        } catch (DomainException $exception) {
            throw ValidationException::withMessages(['compra' => $exception->getMessage()]);
        }

        return response()->json([
            'mensaje' => 'Compra recibida y existencias actualizadas.',
            'data' => (new CompraResource($recibida))->resolve(),
        ]);
    }

    public function anular(int $compra, Request $request): JsonResponse
    {
        try {
            $anulada = $this->operaciones->anularCompra(
                $this->usuarioAutenticado(),
                $compra,
                $request->ip(),
            );
        } catch (DomainException $exception) {
            throw ValidationException::withMessages(['compra' => $exception->getMessage()]);
        }

        return response()->json([
            'mensaje' => 'Compra anulada.',
            'data' => (new CompraResource($anulada))->resolve(),
        ]);
    }

    public function comprobante(int $compra)
    {
        $documento = $this->operaciones->obtenerCompra($this->usuarioAutenticado(), $compra);
        $comprobante = Comprobante::query()->where('id_compra', $documento->id_compra)->firstOrFail();

        return response()->view('comprobantes.interno', [
            'documento' => $documento,
            'comprobante' => $comprobante,
            'tipoDocumento' => 'Compra',
            'tercero' => $documento->proveedor?->razon_social ?? 'Sin proveedor',
            'detalles' => $documento->detalles,
        ]);
    }

    private function usuarioAutenticado(): Usuario
    {
        return auth('api')->user();
    }
}
