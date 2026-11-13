<?php

namespace App\Services\AI\Data;

final readonly class AiCompletion
{
    /**
     * @param  list<AiToolCall>  $toolCalls
     * @param  array<string, mixed>  $usage
     */
    public function __construct(
        public ?string $content,
        public array $toolCalls = [],
        public ?string $finishReason = null,
        public array $usage = [],
    ) {}

    public function hasToolCalls(): bool
    {
        return $this->toolCalls !== [];
    }
}
