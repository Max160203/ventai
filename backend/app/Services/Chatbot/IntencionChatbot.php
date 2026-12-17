<?php

namespace App\Services\Chatbot;

use App\Enums\TipoIntencionChatbot;

final readonly class IntencionChatbot
{
    public function __construct(
        public TipoIntencionChatbot $tipo,
        public ?string $terminoProducto = null,
    ) {}
}
