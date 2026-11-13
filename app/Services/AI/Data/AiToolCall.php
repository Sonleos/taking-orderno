<?php

namespace App\Services\AI\Data;

final readonly class AiToolCall
{
    /**
     * @param  array<string, mixed>  $arguments
     */
    public function __construct(
        public string $id,
        public string $name,
        public array $arguments,
        public string $rawArguments,
    ) {}
}
