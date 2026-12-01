<?php

namespace App\Services\Studio;

use App\Jobs\ArchiveStudioAssetToDriveJob;
use App\Models\ContentStudioAsset;
use App\Models\ContentStudioProject;
use App\Models\ImageProviderSetting;
use App\Models\Organization;
use App\Models\User;
use App\Services\AI\AIUsageTracker;
use App\Services\AI\Gemini\GeminiConfigurationService;
use App\Services\Studio\Contracts\ImageGenerationProviderInterface;
use App\Services\Studio\Providers\CloudflareWorkersAiImageProvider;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class ImageGenerationManager
{
    public function __construct(
        protected ImageGenerationProviderInterface $provider,
        protected GeminiConfigurationService $geminiConfig,
        protected AIUsageTracker $usageTracker,
        protected ?CloudflareWorkersAiImageProvider $cloudflareProvider = null
    ) {
        $this->cloudflareProvider ??= new CloudflareWorkersAiImageProvider();
    }

    /**
     * @return array<string, mixed>
     */
    public function resolveConfiguration(Organization $organization, ?string $requestedModel = null): array
    {
        $setting = ImageProviderSetting::active()
            ->where(function ($q) use ($organization) {
                $q->where('organization_id', $organization->id)->orWhereNull('organization_id');
            })
            ->orderByRaw('organization_id IS NULL ASC')
            ->first();

        $model = $requestedModel
            ?: $setting?->default_model
            ?: (string) config('ai.image_generation.default_model', '@cf/black-forest-labs/flux-2-klein-9b');

        $supportedModels = (array) config('ai.image_generation.supported_models', []);
        if (! isset($supportedModels[$model])) {
            $model = (string) config('ai.image_generation.default_model', '@cf/black-forest-labs/flux-2-klein-9b');
        }

        $geminiApiKey = $setting?->api_key ?: $this->geminiConfig->resolveConfig($organization)['api_key'];
        $cloudflareAccountId = $setting?->cloudflare_account_id ?: config('ai.image_generation.cloudflare.account_id');
        $cloudflareApiToken = $setting?->cloudflare_api_token ?: config('ai.image_generation.cloudflare.api_token');

        $hasGemini = filled($geminiApiKey);
        $hasCloudflare = filled($cloudflareAccountId) && filled($cloudflareApiToken);

        $providerForModel = $this->resolveProviderInstance($model);
        $capabilities = $providerForModel->capabilities($model);

        $isEnabled = $setting ? $setting->is_active : true;
        $configured = $isEnabled && ($hasGemini || $hasCloudflare);

        return [
            'configured' => $configured,
            'capable' => $configured,
            'provider' => $providerForModel->providerKey(),
            'reason' => $configured ? null : 'Configure Cloudflare Workers AI or a Gemini API key in Image Provider settings.',
            'model' => $model,
            'api_key' => $geminiApiKey,
            'cloudflare_account_id' => $cloudflareAccountId,
            'cloudflare_api_token' => $cloudflareApiToken,
            'has_gemini' => $hasGemini,
            'has_cloudflare' => $hasCloudflare,
            'capabilities' => $capabilities,
            'setting' => $setting,
        ];
    }

    /**
     * @param  array{
     *   prompt: string,
     *   negative_prompt?: ?string,
     *   aspect_ratio?: string,
     *   count?: int,
     *   model?: ?string,
     *   asset_type?: string,
     *   title?: ?string,
     *   parent_asset_id?: ?int
     * }  $options
     * @return list<ContentStudioAsset>
     */
    public function generateForProject(
        ContentStudioProject $project,
        array $options,
        ?User $actor = null
    ): array {
        $brand = $project->brand()->with('organization')->firstOrFail();
        $organization = $brand->organization;

        $resolved = $this->resolveConfiguration($organization, $options['model'] ?? null);
        if (! $resolved['configured']) {
            throw new RuntimeException('Image generation provider is not configured or disabled.');
        }

        $aspectRatio = (string) ($options['aspect_ratio'] ?? '1:1');
        $count = max(1, (int) ($options['count'] ?? 1));
        $candidates = $this->candidateModels($resolved, $aspectRatio);

        if ($candidates === []) {
            throw new InvalidArgumentException("No configured image model supports aspect ratio '{$aspectRatio}'.");
        }

        $lastError = null;
        $attemptedModels = [];
        $attemptErrors = [];
        $startedAt = microtime(true);

        foreach ($candidates as $candidate) {
            $model = $candidate['model'];
            $attemptedModels[] = $model;
            $providerInstance = $candidate['provider'];
            $caps = $candidate['capabilities'];
            $attemptStart = microtime(true);

            try {
                $images = $this->generateWithCount($providerInstance, [
                    'api_key' => (string) ($resolved['api_key'] ?? ''),
                    'account_id' => (string) ($resolved['cloudflare_account_id'] ?? ''),
                    'api_token' => (string) ($resolved['cloudflare_api_token'] ?? ''),
                    'model' => $model,
                    'prompt' => $options['prompt'],
                    'negative_prompt' => $caps['supports_negative_prompt'] ? ($options['negative_prompt'] ?? null) : null,
                    'aspect_ratio' => $aspectRatio,
                    'count' => $count,
                    'reference_image_base64' => $options['reference_image_base64'] ?? null,
                    'reference_mime_type' => $options['reference_mime_type'] ?? null,
                ], max(1, (int) $caps['max_images']));

                $durationMs = (int) round((microtime(true) - $attemptStart) * 1000);

                $this->usageTracker->record(
                    organization: $organization,
                    brand: $brand,
                    user: $actor,
                    conversation: null,
                    provider: $providerInstance->providerKey(),
                    model: $model,
                    inputTokens: 0,
                    outputTokens: 0,
                    durationMs: $durationMs,
                    status: 'success',
                );

                $assets = [];
                foreach ($images as $index => $img) {
                    $ext = str_contains($img['mime_type'], 'jpeg') ? 'jpg' : 'png';
                    $tempPath = 'temp-studio/' . $brand->id . '/' . Str::uuid() . ".{$ext}";
                    Storage::disk('local')->put($tempPath, $img['bytes']);

                    $asset = ContentStudioAsset::create([
                        'organization_id' => $organization->id,
                        'brand_id' => $brand->id,
                        'content_studio_project_id' => $project->id,
                        'parent_asset_id' => $options['parent_asset_id'] ?? null,
                        'asset_type' => $options['asset_type'] ?? 'generated_image',
                        'title' => ($options['title'] ?? $project->title) . ($count > 1 ? ' #' . ($index + 1) : ''),
                        'prompt' => $options['prompt'],
                        'negative_prompt' => $options['negative_prompt'] ?? null,
                        'aspect_ratio' => $aspectRatio,
                        'dimensions' => $img['dimensions'] ?? null,
                        'mime_type' => $img['mime_type'],
                        'file_size_bytes' => strlen($img['bytes']),
                        'temp_local_path' => $tempPath,
                        'drive_sync_status' => 'pending',
                        'status' => 'ready',
                        'provider_used' => $providerInstance->providerKey(),
                        'model_used' => $model,
                        'created_by_user_id' => $actor?->id,
                    ]);

                    if (! $project->primary_asset_id) {
                        $project->update(['primary_asset_id' => $asset->id]);
                    }

                    ArchiveStudioAssetToDriveJob::dispatch($asset->id);
                    $assets[] = $asset->refresh();
                }

                return $assets;
            } catch (Throwable $e) {
                $lastError = $e;
                $attemptErrors[] = "{$model} => " . Str::limit($e->getMessage(), 180);
                $this->markModelCooldown($model, $e->getMessage());
            }
        }

        $summary = 'Tried models: ' . implode(', ', $attemptedModels) . '.';
        if (! $resolved['has_cloudflare']) {
            $summary .= ' Cloudflare Workers AI was skipped (Account ID / API Token not configured in Image Provider settings or .env).';
        }
        $details = $attemptErrors !== [] ? (' Errors: [' . implode(' | ', $attemptErrors) . ']') : '';
        $finalMessage = $summary . $details;

        $durationMs = (int) round((microtime(true) - $startedAt) * 1000);
        $this->usageTracker->record(
            organization: $organization,
            brand: $brand,
            user: $actor,
            conversation: null,
            provider: $resolved['provider'],
            model: $resolved['model'],
            inputTokens: 0,
            outputTokens: 0,
            durationMs: $durationMs,
            status: 'failed',
            errorDetails: $finalMessage,
        );

        throw new RuntimeException($finalMessage, 0, $lastError);
    }

    /**
     * @param  array<string, mixed>  $params
     * @return list<array{bytes: string, mime_type: string, dimensions: ?string}>
     */
    protected function generateWithCount(ImageGenerationProviderInterface $provider, array $params, int $maxPerCall): array
    {
        $remaining = max(1, (int) ($params['count'] ?? 1));
        $images = [];

        while ($remaining > 0) {
            $batch = min($remaining, $maxPerCall);
            $batchParams = $params;
            $batchParams['count'] = $batch;

            $generated = $provider->generate($batchParams);
            foreach ($generated as $img) {
                $images[] = $img;
            }

            $remaining -= $batch;
        }

        return $images;
    }

    /**
     * @param  array<string, mixed>  $resolved
     * @return list<array{model: string, provider: ImageGenerationProviderInterface, capabilities: array<string, mixed>}>
     */
    protected function candidateModels(array $resolved, string $aspectRatio): array
    {
        $supported = (array) config('ai.image_generation.supported_models', []);
        $orderedNames = array_values(array_unique(array_merge([$resolved['model']], array_keys($supported))));

        $healthy = [];
        $cooledDown = [];

        foreach ($orderedNames as $modelName) {
            $providerInstance = $this->resolveProviderInstance($modelName);
            $providerKey = $providerInstance->providerKey();

            if ($providerKey === 'cloudflare' && ! $resolved['has_cloudflare']) {
                continue;
            }
            if ($providerKey !== 'cloudflare' && ! $resolved['has_gemini']) {
                continue;
            }

            try {
                $caps = $providerInstance->capabilities($modelName);
            } catch (Throwable) {
                continue;
            }

            if (! in_array($aspectRatio, $caps['aspect_ratios'] ?? ['1:1'], true)) {
                continue;
            }

            $entry = [
                'model' => $modelName,
                'provider' => $providerInstance,
                'capabilities' => $caps,
            ];

            if (Cache::has($this->cooldownKey($modelName))) {
                $cooledDown[] = $entry;
            } else {
                $healthy[] = $entry;
            }
        }

        return array_merge($healthy, $cooledDown);
    }

    protected function resolveProviderInstance(string $model): ImageGenerationProviderInterface
    {
        $meta = config("ai.image_generation.supported_models.{$model}", []);
        $providerKey = $meta['provider'] ?? (str_starts_with($model, '@cf/') ? 'cloudflare' : 'gemini_imagen');

        if ($providerKey === 'cloudflare') {
            return $this->cloudflareProvider;
        }

        return $this->provider;
    }

    protected function markModelCooldown(string $model, string $message): void
    {
        $lower = strtolower($message);
        $ttl = match (true) {
            str_contains($lower, '404') || str_contains($lower, 'not found') => 3600,
            str_contains($lower, '429') || str_contains($lower, 'quota') || str_contains($lower, 'billing') => 300,
            default => 60,
        };

        Cache::put($this->cooldownKey($model), true, $ttl);
    }

    protected function cooldownKey(string $model): string
    {
        return 'ai:image:cooldown:' . md5($model);
    }
}
