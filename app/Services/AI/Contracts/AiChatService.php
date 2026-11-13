<?php

namespace App\Services\AI\Contracts;

use App\Services\AI\Data\AiCompletion;

interface AiChatService
{
    /**
     * Envía una conversación al proveedor y devuelve texto o llamadas a tools.
     *
     * @param  list<array<string, mixed>>  $messages
     * @param  list<array<string, mixed>>  $tools
     */
    public function complete(array $messages, array $tools = []): AiCompletion;
}
