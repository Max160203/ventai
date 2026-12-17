<?php

namespace App\Services\Chatbot;

interface InterpreteIntencion
{
    public function interpretar(string $mensaje): IntencionChatbot;
}
