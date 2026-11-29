<?php

namespace App\Services\AI\DTOs;

class AIRequest
{
    /**
     * @param  list<array{role: string, content: ?string, tool_calls?: list<array<string, mixed>>, tool_results?: list<array<string, mixed>>}>  $messages
     * @param  list<array<string, mixed>>  $tools
     * @param  array<string, mixed>|null  $responseSchema
     */
    public function __construct(
        public readonly string $model,
        public readonly ?string $systemInstruction = null,
        public readonly array $messages = [],
        public readonly array $tools = [],
        public readonly ?array $responseSchema = null,
        public readonly float $temperature = 0.7,
        public readonly int $maxOutputTokens = 4096,
        public readonly int $timeoutSeconds = 60,
        public readonly ?string $apiKey = null,
        public readonly ?string $baseUrl = null,
    ) {}
}
