<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ComercialConsultaRequest;
use App\Http\Requests\VentaRequest;
use App\Http\Resources\VentaResource;
use App\Models\Comprobante;
use App\Models\Usuario;
use App\Services\OperacionComercialService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;

class VentaController extends Controller
{
    public function __construct(private readonly OperacionComercialService $operaciones) {}

    public function index(ComercialConsultaRequest $request): AnonymousResourceCollection
    {
        return VentaResource::collection(
            $this->operaciones->listarVentas($this->usuarioAutenticado(), $request->validated())
        );
    }

    public function store(VentaRequest $request): JsonResponse
    {
        try {
            $venta = $this->operaciones->crearVenta(
                $this->usuarioAutenticado(),
                $request->validated(),
                $request->ip(),
            );
        } catch (DomainException $exception) {
            throw ValidationException::withMessages(['venta' => $exception->getMessage()]);
        }

        return response()->json([
            'mensaje' => 'Venta registrada.',
            'data' => (new VentaResource($venta))->resolve(),
        ], 201);
    }

    public function show(int $venta): VentaResource
    {
        return new VentaResource($this->operaciones->obtenerVenta($this->usuarioAutenticado(), $venta));
    }

    public function anular(int $venta, Request $request): JsonResponse
    {
        try {
            $anulada = $this->operaciones->anularVenta(
                $this->usuarioAutenticado(),
                $venta,
                $request->ip(),
            );
        } catch (DomainException $exception) {
            throw ValidationException::withMessages(['venta' => $exception->getMessage()]);
        }

        return response()->json([
            'mensaje' => 'Venta anulada y stock restituido.',
            'data' => (new VentaResource($anulada))->resolve(),
        ]);
    }

    public function comprobante(int $venta)
    {
        $documento = $this->operaciones->obtenerVenta($this->usuarioAutenticado(), $venta);
        $comprobante = Comprobante::query()->where('id_venta', $documento->id_venta)->firstOrFail();

        return response()->view('comprobantes.interno', [
            'documento' => $documento,
            'comprobante' => $comprobante,
            'tipoDocumento' => 'Venta',
            'tercero' => $documento->cliente?->nombre ?? 'Consumidor final',
            'detalles' => $documento->detalles,
        ]);
    }

    private function usuarioAutenticado(): Usuario
    {
        return auth('api')->user();
    }
}
