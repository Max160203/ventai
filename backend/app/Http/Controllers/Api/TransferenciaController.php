<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\DespacharTransferenciaRequest;
use App\Http\Requests\RecibirTransferenciaRequest;
use App\Http\Requests\TransferenciaConsultaRequest;
use App\Http\Requests\TransferenciaRequest;
use App\Http\Requests\TransicionTransferenciaRequest;
use App\Http\Resources\TransferenciaResource;
use App\Models\Transferencia;
use App\Models\Usuario;
use App\Services\TransferenciaService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;

class TransferenciaController extends Controller
{
    public function __construct(private readonly TransferenciaService $transferencias) {}

    public function opciones(): JsonResponse
    {
        return response()->json(['data' => $this->transferencias->opciones($this->usuarioAutenticado())]);
    }

    public function index(TransferenciaConsultaRequest $request): AnonymousResourceCollection
    {
        return TransferenciaResource::collection(
            $this->transferencias->listar($this->usuarioAutenticado(), $request->validated())
        );
    }

    public function store(TransferenciaRequest $request): JsonResponse
    {
        try {
            $transferencia = $this->transferencias->solicitar(
                $this->usuarioAutenticado(),
                $request->validated(),
                $request->ip(),
            );
        } catch (DomainException $exception) {
            throw ValidationException::withMessages(['transferencia' => $exception->getMessage()]);
        }

        return response()->json([
            'mensaje' => 'Transferencia solicitada y pendiente de autorización.',
            'data' => (new TransferenciaResource($transferencia))->resolve(),
        ], 201);
    }

    public function show(int $transferencia): TransferenciaResource
    {
        return new TransferenciaResource($this->transferencias->obtener($this->usuarioAutenticado(), $transferencia));
    }

    public function autorizar(int $transferencia, TransicionTransferenciaRequest $request): JsonResponse
    {
        try {
            $resultado = $this->transferencias->autorizar(
                $this->usuarioAutenticado(),
                $transferencia,
                $request->validated('observacion'),
                $request->ip(),
            );
        } catch (DomainException $exception) {
            throw ValidationException::withMessages(['transferencia' => $exception->getMessage()]);
        }

        return $this->respuestaTransicion('Transferencia autorizada.', $resultado);
    }

    public function rechazar(int $transferencia, TransicionTransferenciaRequest $request): JsonResponse
    {
        try {
            $resultado = $this->transferencias->rechazar(
                $this->usuarioAutenticado(),
                $transferencia,
                $request->validated('observacion'),
                $request->ip(),
            );
        } catch (DomainException $exception) {
            throw ValidationException::withMessages(['transferencia' => $exception->getMessage()]);
        }

        return $this->respuestaTransicion('Transferencia rechazada.', $resultado);
    }

    public function cancelar(int $transferencia, TransicionTransferenciaRequest $request): JsonResponse
    {
        try {
            $resultado = $this->transferencias->cancelar(
                $this->usuarioAutenticado(),
                $transferencia,
                $request->validated('observacion'),
                $request->ip(),
            );
        } catch (DomainException $exception) {
            throw ValidationException::withMessages(['transferencia' => $exception->getMessage()]);
        }

        return $this->respuestaTransicion('Transferencia cancelada.', $resultado);
    }

    public function despachar(int $transferencia, DespacharTransferenciaRequest $request): JsonResponse
    {
        try {
            $resultado = $this->transferencias->despachar(
                $this->usuarioAutenticado(),
                $transferencia,
                $request->validated(),
                $request->ip(),
            );
        } catch (DomainException $exception) {
            throw ValidationException::withMessages(['transferencia' => $exception->getMessage()]);
        }

        return $this->respuestaTransicion('Transferencia despachada; el stock de origen fue descontado.', $resultado);
    }

    public function recibir(int $transferencia, RecibirTransferenciaRequest $request): JsonResponse
    {
        try {
            $resultado = $this->transferencias->recibir(
                $this->usuarioAutenticado(),
                $transferencia,
                $request->validated(),
                $request->ip(),
            );
        } catch (DomainException $exception) {
            throw ValidationException::withMessages(['transferencia' => $exception->getMessage()]);
        }

        return $this->respuestaTransicion('Transferencia recibida; las cantidades informadas fueron ingresadas al stock.', $resultado);
    }

    private function respuestaTransicion(string $mensaje, Transferencia $transferencia): JsonResponse
    {
        return response()->json([
            'mensaje' => $mensaje,
            'data' => (new TransferenciaResource($transferencia))->resolve(),
        ]);
    }

    private function usuarioAutenticado(): Usuario
    {
        return auth('api')->user();
    }
}
