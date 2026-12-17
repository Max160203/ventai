<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AlertaConsultaRequest;
use App\Http\Resources\AlertaInventarioResource;
use App\Models\Usuario;
use App\Services\AlertasService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AlertaInventarioController extends Controller
{
    public function __construct(private readonly AlertasService $alertas) {}

    public function index(AlertaConsultaRequest $request): AnonymousResourceCollection
    {
        return AlertaInventarioResource::collection(
            $this->alertas->listar($this->usuarioAutenticado(), $request->validated())
        );
    }

    private function usuarioAutenticado(): Usuario
    {
        return auth('api')->user();
    }
}
