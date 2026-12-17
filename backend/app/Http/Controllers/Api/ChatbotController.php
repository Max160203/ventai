<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChatbotConsultaRequest;
use App\Models\Usuario;
use App\Services\ChatbotService;
use Illuminate\Http\JsonResponse;

class ChatbotController extends Controller
{
    public function __construct(private readonly ChatbotService $chatbot) {}

    public function consultar(ChatbotConsultaRequest $request): JsonResponse
    {
        return response()->json([
            'data' => $this->chatbot->consultar(
                $this->usuarioAutenticado(),
                $request->validated(),
            ),
        ]);
    }

    private function usuarioAutenticado(): Usuario
    {
        return auth('api')->user();
    }
}
