<?php

namespace App\Services\AI\Gemini;

use App\Services\AI\DTOs\AIRequest;
use Illuminate\Support\Facades\Cache;

class GeminiModelRouter
{
    /**
     * @return list<string>
     */
    public function candidatesForRequest(AIRequest $request): array
    {
        $needsTools = ! empty($request->tools);
        $needsSchema = $request->responseSchema !== null;
        $estimatedChars = $this->estimateRequestChars($request);
        $fitsOpenModels = ! $needsTools && ! $needsSchema && $estimatedChars <= 24000;

        $catalog = (array) config('ai.providers.gemini.models', []);
        $fallbackList = (array) config('ai.providers.gemini.fallback_models', [
            'gemini-3.5-flash-lite',
            'gemini-3.1-flash-lite-preview',
            'gemini-2.5-flash-lite',
            'gemini-2.5-flash',
            'gemini-3.6-flash',
            'gemini-3-flash-preview',
            'gemini-3.8-flash',
            'gemini-4-hydrogen',
            'gemma-4-31b-it',
            'gemma-4-26b-it',
        ]);

        $pool = array_values(array_unique(array_filter(array_merge([$request->model], $fallbackList))));

        $eligible = array_values(array_filter($pool, function (string $model) use ($catalog, $needsTools, $needsSchema, $fitsOpenModels): bool {
            $meta = $catalog[$model] ?? null;
            if (! is_array($meta)) {
                return ! $this->isOpenModel($model) || $fitsOpenModels;
            }

            if ($needsTools && empty($meta['supports_tools'])) {
                return false;
            }

            if ($needsSchema && empty($meta['supports_schema'])) {
                return false;
            }

            if (($meta['tier'] ?? null) === 'open' && ! $fitsOpenModels) {
                return false;
            }

            return true;
        }));

        if ($eligible === []) {
            $eligible = [$request->model];
        }

        return $this->rankModels($eligible, $catalog, $request->model, $needsTools || $needsSchema);
    }

    /**
     * @return list<string>
     */
    public function candidatesForGroundedSearch(): array
    {
        $models = (array) config('ai.providers.gemini.grounded_search_models', [
            'gemini-2.5-flash',
            'gemini-2.5-flash-lite',
            'gemini-flash-latest',
        ]);

        $catalog = (array) config('ai.providers.gemini.models', []);

        return $this->rankModels(array_values(array_unique(array_filter($models))), $catalog, null, true);
    }

    public function supportsSystemInstruction(string $model): bool
    {
        $catalog = (array) config('ai.providers.gemini.models', []);
        if (isset($catalog[$model]['supports_system'])) {
            return (bool) $catalog[$model]['supports_system'];
        }

        return ! $this->isOpenModel($model);
    }

    public function recordRequest(string $model): void
    {
        $minuteKey = $this->rpmKey($model);
        $dayKey = $this->rpdKey($model);

        $rpm = (int) Cache::get($minuteKey, 0);
        Cache::put($minuteKey, $rpm + 1, 120);

        $rpd = (int) Cache::get($dayKey, 0);
        Cache::put($dayKey, $rpd + 1, 86400);
    }

    public function markFailure(string $model, int $status, string $message = ''): void
    {
        $ttl = match (true) {
            $status === 404 => 3600,
            $status === 429 && $this->looksLikeQuotaExhausted($message) => 300,
            $status === 429 => 60,
            in_array($status, [500, 502, 503, 504], true) => 45,
            default => 0,
        };

        if ($ttl > 0) {
            Cache::put($this->cooldownKey($model), $status, $ttl);
        }
    }

    public function isInCooldown(string $model): bool
    {
        return Cache::has($this->cooldownKey($model));
    }

    /**
     * @param  list<string>  $models
     * @param  array<string, array<string, mixed>>  $catalog
     * @return list<string>
     */
    protected function rankModels(array $models, array $catalog, ?string $preferredModel, bool $preferStructuredTier): array
    {
        $scored = [];

        foreach ($models as $index => $model) {
            $meta = $catalog[$model] ?? [];
            $rpmLimit = max(1, (int) ($meta['rpm'] ?? 5));
            $rpdLimit = max(1, (int) ($meta['rpd'] ?? 20));
            $rpmUsed = (int) Cache::get($this->rpmKey($model), 0);
            $rpdUsed = (int) Cache::get($this->rpdKey($model), 0);

            $inCooldown = $this->isInCooldown($model);
            $cooldownStatus = $inCooldown ? (int) Cache::get($this->cooldownKey($model), 0) : 0;
            $rpmSaturated = $rpmUsed >= $rpmLimit;
            $rpdSaturated = $rpdUsed >= $rpdLimit;

            // Lower score = higher priority
            $penalty = 0;
            if ($cooldownStatus === 404) {
                $penalty += 100000;
            } elseif ($inCooldown) {
                $penalty += 50000;
            }

            if ($rpdSaturated) {
                $penalty += 20000;
            } elseif ($rpmSaturated) {
                $penalty += 10000;
            }

            // Tier preference: offload plain-text to high-RPD lite/open tiers, structured to lite first
            $tier = $meta['tier'] ?? 'flash';
            $tierWeight = match ($tier) {
                'lite' => 100,
                'open' => $preferStructuredTier ? 500 : 120,
                default => 300,
            };

            // Usage ratio (0..100) spreads load across models in the same tier
            $usageRatio = (int) round((($rpdUsed / $rpdLimit) * 60) + (($rpmUsed / $rpmLimit) * 40));

            // Keep preferred model slightly ahead only if it is healthy and has headroom
            $preferredBonus = ($model === $preferredModel && ! $inCooldown && ! $rpmSaturated && ! $rpdSaturated && $rpdUsed < ($rpdLimit * 0.6))
                ? -50
                : 0;

            $scored[] = [
                'model' => $model,
                'score' => $penalty + $tierWeight + $usageRatio + $preferredBonus,
                'index' => $index,
            ];
        }

        usort($scored, fn (array $a, array $b) => [$a['score'], $a['index']] <=> [$b['score'], $b['index']]);

        return array_values(array_column($scored, 'model'));
    }

    protected function estimateRequestChars(AIRequest $request): int
    {
        $chars = mb_strlen((string) $request->systemInstruction);
        foreach ($request->messages as $msg) {
            $chars += mb_strlen((string) ($msg['content'] ?? ''));
        }

        return $chars;
    }

    protected function isOpenModel(string $model): bool
    {
        return str_starts_with(strtolower($model), 'gemma-');
    }

    protected function looksLikeQuotaExhausted(string $message): bool
    {
        $lower = strtolower($message);

        return str_contains($lower, 'quota')
            || str_contains($lower, 'exceeded')
            || str_contains($lower, 'billing')
            || str_contains($lower, 'resource_exhausted');
    }

    protected function cooldownKey(string $model): string
    {
        return 'ai:gemini:cooldown:' . $model;
    }

    protected function rpmKey(string $model): string
    {
        return 'ai:gemini:rpm:' . $model . ':' . now()->format('YmdHi');
    }

    protected function rpdKey(string $model): string
    {
        return 'ai:gemini:rpd:' . $model . ':' . now()->format('Ymd');
    }
}
