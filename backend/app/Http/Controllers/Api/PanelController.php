<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PanelConsultaRequest;
use App\Services\PanelService;
use Illuminate\Http\JsonResponse;

class PanelController extends Controller
{
    public function __construct(private readonly PanelService $panel) {}

    public function index(PanelConsultaRequest $request): JsonResponse
    {
        return response()->json([
            'data' => $this->panel->resumen(
                auth('api')->user(),
                $request->validated('id_sucursal'),
            ),
        ]);
    }
}
