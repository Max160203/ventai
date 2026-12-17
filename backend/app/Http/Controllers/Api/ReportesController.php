<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReporteConsultaRequest;
use App\Models\Usuario;
use App\Services\ReportesService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportesController extends Controller
{
    public function __construct(private readonly ReportesService $reportes) {}

    public function index(string $tipo, ReporteConsultaRequest $request): JsonResponse
    {
        $this->validarTipo($tipo);
        $consulta = $this->reportes->consulta(
            $this->usuarioAutenticado(),
            $tipo,
            $request->validated(),
        );

        return response()->json(
            $consulta->paginate((int) $request->validated('por_pagina', 25))->withQueryString()
        );
    }

    public function csv(string $tipo, ReporteConsultaRequest $request): StreamedResponse
    {
        $this->validarTipo($tipo);
        $consulta = $this->reportes->consulta(
            $this->usuarioAutenticado(),
            $tipo,
            $request->validated(),
        );
        $encabezados = $this->reportes->encabezados($tipo);

        return response()->streamDownload(function () use ($consulta, $encabezados): void {
            $salida = fopen('php://output', 'wb');
            if ($salida === false) {
                throw new \RuntimeException('No se pudo abrir la salida del archivo CSV.');
            }

            fwrite($salida, "\xEF\xBB\xBF");
            fputcsv($salida, $encabezados, ';', '"', '\\');

            foreach ($consulta->cursor() as $fila) {
                $valores = [];
                foreach ($encabezados as $campo) {
                    $valor = $fila->{$campo} ?? '';
                    $valores[] = $this->protegerFormulaCsv($valor);
                }
                fputcsv($salida, $valores, ';', '"', '\\');
            }

            fclose($salida);
        }, "inventia_{$tipo}_".now()->format('Ymd_His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function validarTipo(string $tipo): void
    {
        abort_unless(in_array($tipo, $this->reportes->tipos(), true), 404);
    }

    private function protegerFormulaCsv(mixed $valor): mixed
    {
        if (! is_string($valor)) {
            return $valor;
        }

        return preg_match('/^[\t\r\n ]*[=+\-@]/', $valor) === 1 ? "'".$valor : $valor;
    }

    private function usuarioAutenticado(): Usuario
    {
        return auth('api')->user();
    }
}
