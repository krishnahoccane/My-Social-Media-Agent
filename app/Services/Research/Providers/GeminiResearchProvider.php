<?php

namespace App\Services\Research\Providers;

use App\Models\Brand;
use App\Models\Organization;
use App\Services\AI\AIRequestHandler;
use App\Services\AI\Gemini\GeminiConfigurationService;
use App\Services\Research\Contracts\ResearchProviderInterface;

class GeminiResearchProvider implements ResearchProviderInterface
{
    public function __construct(
        protected AIRequestHandler $requestHandler,
        protected GeminiConfigurationService $geminiConfig
    ) {}

    public function providerKey(): string
    {
        return 'gemini';
    }

    public function isConfigured(?int $organizationId = null): bool
    {
        $org = $organizationId ? Organization::find($organizationId) : null;
        $config = $this->geminiConfig->resolveConfig($org);

        return filled($config['api_key']);
    }

    public function analyze(
        int $organizationId,
        ?int $brandId,
        ?int $userId,
        string $systemInstruction,
        string $prompt,
        array $evidence = [],
        ?array $responseSchema = null
    ): array {
        $organization = Organization::findOrFail($organizationId);
        $brand = $brandId ? Brand::forOrganization($organization)->find($brandId) : null;
        $user = $userId ? \App\Models\User::find($userId) : null;

        $evidenceBlock = empty($evidence)
            ? 'No external web sources were returned.'
            : json_encode($evidence, JSON_PRETTY_PRINT);

        $fullPrompt = $prompt . "\n\nCollected Evidence Sources:\n" . $evidenceBlock
            . "\n\nRules: Only cite sources from Collected Evidence Sources. Never invent URLs, statistics, or engagement numbers. Clearly distinguish observed facts from AI interpretations.";

        $response = $this->requestHandler->send(
            organization: $organization,
            brand: $brand,
            user: $user,
            conversation: null,
            systemInstruction: $systemInstruction,
            messages: [['role' => 'user', 'content' => $fullPrompt]],
            responseSchema: $responseSchema,
            temperature: 0.3,
        );

        return $response->structuredData ?? ['raw_text' => $response->content];
    }
}
