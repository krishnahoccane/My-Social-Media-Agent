<?php

namespace App\Services\Research\Providers;

use App\Models\Organization;
use App\Models\ResearchProviderSetting;
use App\Services\AI\Gemini\GeminiConfigurationService;
use App\Services\AI\Gemini\GeminiModelRouter;
use App\Services\Research\Contracts\SearchProviderInterface;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GroundedSearchProvider implements SearchProviderInterface
{
    public function __construct(
        protected GeminiConfigurationService $geminiConfig,
        protected ?GeminiModelRouter $router = null
    ) {
        $this->router ??= new GeminiModelRouter();
    }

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
        $timeout = (int) config('research.request_timeout_seconds', 45);
        $models = $this->router->candidatesForGroundedSearch();

        $response = null;
        $lastError = 'Grounded search failed.';

        foreach ($models as $model) {
            $endpoint = "{$gemini['base_url']}/models/{$model}:generateContent";
            $this->router->recordRequest($model);

            try {
                $attempt = Http::timeout($timeout)
                    ->withHeaders(['x-goog-api-key' => $gemini['api_key']])
                    ->withOptions(['force_ip_resolve' => 'v4'])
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
            } catch (\Throwable $e) {
                $lastError = $e->getMessage();
                continue;
            }

            if ($attempt->successful()) {
                $response = $attempt;
                break;
            }

            $status = $attempt->status();
            $message = $attempt->json('error.message') ?? $attempt->body();
            $lastError = "Grounded search failed ({$status}): {$message}";

            if (in_array($status, [404, 429, 500, 502, 503, 504], true)) {
                $this->router->markFailure($model, $status, (string) $message);
                continue;
            }

            throw new RuntimeException($lastError);
        }

        if (! $response) {
            throw new RuntimeException($lastError);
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
