<?php

namespace App\Services\AI\Contracts;

use App\Services\AI\DTOs\AIRequest;
use App\Services\AI\DTOs\AIResponse;

interface AIProviderInterface
{
    public function driver(): string;

    public function generate(AIRequest $request): AIResponse;

    /**
     * @param  callable(string): void  $onChunk
     */
    public function stream(AIRequest $request, callable $onChunk): AIResponse;
}
