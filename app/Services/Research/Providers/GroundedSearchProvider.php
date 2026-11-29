<?php

namespace App\Services\Research\Providers;

use App\Models\Organization;
use App\Models\ResearchProviderSetting;
use App\Services\AI\Gemini\GeminiConfigurationService;
use App\Services\Research\Contracts\SearchProviderInterface;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GroundedSearchProvider implements SearchProviderInterface
{
    public function __construct(
        protected GeminiConfigurationService $geminiConfig
    ) {}

    public function providerKey(): string
    {
        return 'gemini_grounded';
    }

    public function isConfigured(?int $organizationId = null): bool
    {
        if (! config('research.grounded_search_enabled', true)) {
            return false;
        }

        $setting = $organizationId
            ? ResearchProviderSetting::active()->where('organization_id', $organizationId)->first()
            : null;

        if ($setting && filled($setting->api_key)) {
            return true;
        }

        $org = $organizationId ? Organization::find($organizationId) : null;
        $gemini = $this->geminiConfig->resolveConfig($org);

        return filled($gemini['api_key']);
    }

    public function search(string $query, array $options = []): array
    {
        $organizationId = isset($options['organization_id']) ? (int) $options['organization_id'] : null;
        if (! $this->isConfigured($organizationId)) {
            throw new RuntimeException('No live research search provider is configured. Set GEMINI_API_KEY or configure a research provider.');
        }

        $org = $organizationId ? Organization::find($organizationId) : null;
        $gemini = $this->geminiConfig->resolveConfig($org);

        $endpoint = "{$gemini['base_url']}/models/{$gemini['model']}:generateContent";
        $timeout = (int) config('research.request_timeout_seconds', 45);

        $response = Http::timeout($timeout)
            ->withHeaders(['x-goog-api-key' => $gemini['api_key']])
            ->acceptJson()
            ->post($endpoint, [
                'contents' => [
                    [
                        'role' => 'user',
                        'parts' => [['text' => "Find verifiable public web sources and concise factual excerpts for: {$query}"]],
                    ],
                ],
                'tools' => [
                    ['google_search' => (object) []],
                ],
            ]);

        if ($response->failed()) {
            $message = $response->json('error.message') ?? $response->body();
            throw new RuntimeException("Grounded search failed ({$response->status()}): {$message}");
        }

        $payload = $response->json() ?? [];
        $chunks = $payload['candidates'][0]['groundingMetadata']['groundingChunks'] ?? [];
        $textSummary = $payload['candidates'][0]['content']['parts'][0]['text'] ?? '';

        $results = [];
        foreach ($chunks as $chunk) {
            $web = $chunk['web'] ?? null;
            if (! is_array($web) || empty($web['uri'])) {
                continue;
            }

            $results[] = [
                'title' => (string) ($web['title'] ?? 'Web Source'),
                'url' => (string) $web['uri'],
                'snippet' => mb_substr((string) $textSummary, 0, 400),
                'publisher' => parse_url((string) $web['uri'], PHP_URL_HOST) ?: null,
                'published_at' => null,
                'source_type' => 'web',
            ];
        }

        return array_slice($results, 0, (int) config('research.max_sources_per_query', 10));
    }
}
