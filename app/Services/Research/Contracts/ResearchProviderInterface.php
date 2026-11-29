<?php

namespace App\Services\Research\Contracts;

interface ResearchProviderInterface
{
    public function providerKey(): string;

    public function isConfigured(?int $organizationId = null): bool;

    /**
     * @param  list<array<string, mixed>>  $evidence
     * @param  array<string, mixed>|null  $responseSchema
     * @return array<string, mixed>
     */
    public function analyze(
        int $organizationId,
        ?int $brandId,
        ?int $userId,
        string $systemInstruction,
        string $prompt,
        array $evidence = [],
        ?array $responseSchema = null
    ): array;
}
