<?php

namespace App\Services\Research\Contracts;

interface SearchProviderInterface
{
    public function providerKey(): string;

    public function isConfigured(?int $organizationId = null): bool;

    /**
     * @param  array<string, mixed>  $options
     * @return list<array{
     *   title: string,
     *   url: string,
     *   snippet: string,
     *   publisher?: ?string,
     *   published_at?: ?string,
     *   source_type?: string
     * }>
     */
    public function search(string $query, array $options = []): array;
}
