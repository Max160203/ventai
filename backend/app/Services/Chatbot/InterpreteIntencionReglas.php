<?php

namespace App\Services\Chatbot;

use App\Enums\TipoIntencionChatbot;
use Illuminate\Support\Str;

class InterpreteIntencionReglas implements InterpreteIntencion
{
    public function interpretar(string $mensaje): IntencionChatbot
    {
        $texto = mb_strtolower(Str::squish($mensaje));
        $textoNormalizado = Str::ascii($texto);

        if (preg_match('/\bminimos?\b/', $textoNormalizado)
            && preg_match('/\b(bajo|debajo|alertas?)\b/', $textoNormalizado)) {
            return new IntencionChatbot(TipoIntencionChatbot::PRODUCTOS_BAJO_MINIMO);
        }

        $terminoProducto = $this->extraerTerminoProducto($texto);
        $esDisponibilidad = preg_match(
            '/\b(disponibilidad|disponible|sucursales?|donde)\b/',
            $textoNormalizado,
        ) === 1;
        $esConsultaStock = preg_match('/\b(stock|existencias?)\b/', $textoNormalizado) === 1;

        if ($esDisponibilidad) {
            return new IntencionChatbot(
                TipoIntencionChatbot::DISPONIBILIDAD_SUCURSAL,
                $terminoProducto,
            );
        }

        if ($esConsultaStock || $terminoProducto !== null) {
            return new IntencionChatbot(
                TipoIntencionChatbot::STOCK_PRODUCTO,
                $terminoProducto,
            );
        }

        return new IntencionChatbot(TipoIntencionChatbot::NO_RECONOCIDA);
    }

    private function extraerTerminoProducto(string $texto): ?string
    {
        $patrones = [
            '/\b(?:stock|existencias?|disponibilidad)\s+(?:de|del)\s+(.+)$/iu',
            '/\b(?:en\s+qu[eé]\s+sucursales?|d[oó]nde)\s+(?:hay|tienen|se\s+encuentra|est[aá]\s+disponible)?\s*(?:(?:stock|existencias?|disponibilidad)\s+(?:de|del)\s+)?(.+)$/iu',
            '/\b(?:hay|tienen)\s+(?:stock|existencias?|disponibilidad)\s+(?:de|del)\s+(.+)$/iu',
        ];

        foreach ($patrones as $patron) {
            if (preg_match($patron, $texto, $coincidencia) !== 1) {
                continue;
            }

            $termino = trim($coincidencia[1], " \t\n\r\0\x0B\"'¿?¡!.,;:");
            $termino = Str::squish($termino);
            $terminoNormalizado = Str::ascii($termino);

            if (in_array($terminoNormalizado, ['stock', 'existencia', 'existencias', 'disponibilidad'], true)) {
                return null;
            }

            return $termino === '' ? null : $termino;
        }

        return null;
    }
}
