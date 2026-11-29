<?php

namespace App\Services\AI\DTOs;

class AIResponse
{
    /**
     * @param  list<array{name: string, args: array<string, mixed>}>  $toolCalls
     * @param  array<string, mixed>|null  $structuredData
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public readonly string $content = '',
        public readonly array $toolCalls = [],
        public readonly ?array $structuredData = null,
        public readonly int $inputTokens = 0,
        public readonly int $outputTokens = 0,
        public readonly string $finishReason = 'STOP',
        public readonly array $raw = [],
    ) {}

    public function hasToolCalls(): bool
    {
        return count($this->toolCalls) > 0;
    }
}
