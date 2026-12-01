<?php

namespace App\Services\AI\Gemini;

use App\Models\AiModelSetting;
use App\Models\AiProvider;
use App\Models\Organization;

class GeminiConfigurationService
{
    public function resolveProvider(?Organization $organization = null): ?AiProvider
    {
        if ($organization) {
            $orgProvider = AiProvider::active()
                ->where('organization_id', $organization->id)
                ->where('driver', 'gemini')
                ->first();

            if ($orgProvider) {
                return $orgProvider;
            }
        }

        return AiProvider::active()
            ->whereNull('organization_id')
            ->where('driver', 'gemini')
            ->first();
    }

    /**
     * @return array{
     *   provider: ?AiProvider,
     *   model_setting: ?AiModelSetting,
     *   api_key: ?string,
     *   base_url: string,
     *   model: string,
     *   timeout_seconds: int,
     *   max_retries: int
     * }
     */
    public function resolveConfig(?Organization $organization = null, ?string $requestedModel = null): array
    {
        $provider = $this->resolveProvider($organization);
        $fallback = config('ai.providers.gemini', []);

        $model = $requestedModel
            ?: $provider?->default_model
            ?: ($fallback['default_model'] ?? 'gemini-3.5-flash-lite');

        $modelSetting = $provider
            ? $provider->modelSettings()->where('model_name', $model)->where('is_active', true)->first()
            : null;

        return [
            'provider' => $provider,
            'model_setting' => $modelSetting,
            'api_key' => $provider?->api_key ?: ($fallback['api_key'] ?? null),
            'base_url' => rtrim((string) ($provider?->base_url ?: ($fallback['base_url'] ?? 'https://generativelanguage.googleapis.com/v1beta')), '/'),
            'model' => $model,
            'timeout_seconds' => (int) ($provider?->timeout_seconds ?: ($fallback['timeout_seconds'] ?? 60)),
            'max_retries' => (int) ($fallback['max_retries'] ?? 2),
        ];
    }
}
