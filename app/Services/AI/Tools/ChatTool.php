<?php

namespace App\Services\AI\Tools;

use App\Models\ChatSession;

interface ChatTool
{
    public function name(): string;

    public function description(): string;

    /**
     * JSON Schema de los argumentos aceptados.
     *
     * @return array<string, mixed>
     */
    public function parameters(): array;

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    public function handle(array $arguments, ChatSession $session): array;
}
