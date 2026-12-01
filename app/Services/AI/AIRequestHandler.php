<?php

namespace App\Services\AI;

use App\Models\AiConversation;
use App\Models\Brand;
use App\Models\Organization;
use App\Models\User;
use App\Services\AI\Contracts\AIProviderInterface;
use App\Services\AI\DTOs\AIRequest;
use App\Services\AI\DTOs\AIResponse;
use App\Services\AI\Gemini\GeminiConfigurationService;
use Throwable;

class AIRequestHandler
{
    public function __construct(
        protected AIProviderInterface $provider,
        protected GeminiConfigurationService $geminiConfig,
        protected AIUsageTracker $usageTracker
    ) {}

    /**
     * @param  list<array<string, mixed>>  $messages
     * @param  list<array<string, mixed>>  $tools
     * @param  array<string, mixed>|null  $responseSchema
     */
    public function send(
        Organization $organization,
        ?Brand $brand,
        ?User $user,
        ?AiConversation $conversation,
        ?string $systemInstruction,
        array $messages,
        array $tools = [],
        ?array $responseSchema = null,
        ?string $requestedModel = null,
        float $temperature = 0.7,
        ?callable $streamCallback = null
    ): AIResponse {
        $resolved = $this->geminiConfig->resolveConfig($organization, $requestedModel);

        $request = new AIRequest(
            model: $resolved['model'],
            systemInstruction: $systemInstruction,
            messages: $messages,
            tools: $tools,
            responseSchema: $responseSchema,
            temperature: $temperature,
            maxOutputTokens: $resolved['model_setting']?->max_output_tokens ?? 8192,
            timeoutSeconds: $resolved['timeout_seconds'],
            apiKey: $resolved['api_key'],
            baseUrl: $resolved['base_url'],
        );

        $startedAt = microtime(true);

        try {
            $response = $streamCallback
                ? $this->provider->stream($request, $streamCallback)
                : $this->provider->generate($request);

            $durationMs = (int) round((microtime(true) - $startedAt) * 1000);

            $this->usageTracker->record(
                organization: $organization,
                brand: $brand,
                user: $user,
                conversation: $conversation,
                provider: $this->provider->driver(),
                model: $resolved['model'],
                inputTokens: $response->inputTokens,
                outputTokens: $response->outputTokens,
                durationMs: $durationMs,
                status: 'success',
                modelSetting: $resolved['model_setting'],
            );

            return $response;
        } catch (Throwable $e) {
            $durationMs = (int) round((microtime(true) - $startedAt) * 1000);

            $this->usageTracker->record(
                organization: $organization,
                brand: $brand,
                user: $user,
                conversation: $conversation,
                provider: $this->provider->driver(),
                model: $resolved['model'],
                inputTokens: 0,
                outputTokens: 0,
                durationMs: $durationMs,
                status: 'failed',
                errorDetails: $e->getMessage(),
                modelSetting: $resolved['model_setting'],
            );

            throw $e;
        }
    }
}
