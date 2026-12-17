<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\BitacoraConsultaRequest;
use App\Http\Resources\BitacoraAuditoriaResource;
use App\Models\Usuario;
use App\Services\BitacoraService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BitacoraController extends Controller
{
    public function __construct(private readonly BitacoraService $bitacora) {}

    public function index(BitacoraConsultaRequest $request): AnonymousResourceCollection
    {
        return BitacoraAuditoriaResource::collection(
            $this->bitacora->listar($this->usuarioAutenticado(), $request->validated())
        );
    }

    private function usuarioAutenticado(): Usuario
    {
        return auth('api')->user();
    }
}
