<?php

namespace App\Services\Studio;

use App\Jobs\ArchiveStudioAssetToDriveJob;
use App\Models\Brand;
use App\Models\ContentStudioAsset;
use App\Models\ContentStudioProject;
use App\Models\ImageProviderSetting;
use App\Models\Organization;
use App\Models\User;
use App\Services\AI\AIUsageTracker;
use App\Services\AI\Gemini\GeminiConfigurationService;
use App\Services\Studio\Contracts\ImageGenerationProviderInterface;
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
        protected AIUsageTracker $usageTracker
    ) {}

    /**
     * @return array{configured: bool, model: string, api_key: ?string, capabilities: array<string, mixed>, setting: ?ImageProviderSetting}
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
            ?: (string) config('ai.image_generation.default_model', 'imagen-3.0-generate-002');

        $apiKey = $setting?->api_key ?: $this->geminiConfig->resolveConfig($organization)['api_key'];
        $capabilities = $this->provider->capabilities($model);

        $configured = filled($apiKey) && ($setting ? $setting->is_active : true);

        return [
            'configured' => $configured,
            'capable' => $configured,
            'provider' => $this->provider->providerKey(),
            'reason' => $configured ? null : 'Configure an active Gemini API key or Image Provider setting.',
            'model' => $model,
            'api_key' => $apiKey,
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

        $caps = $resolved['capabilities'];
        $aspectRatio = (string) ($options['aspect_ratio'] ?? '1:1');
        if (! in_array($aspectRatio, $caps['aspect_ratios'], true)) {
            throw new InvalidArgumentException("Aspect ratio '{$aspectRatio}' is not supported by model '{$resolved['model']}'.");
        }

        $count = max(1, (int) ($options['count'] ?? 1));
        if ($count > $caps['max_images']) {
            throw new InvalidArgumentException("Requested {$count} images, but model '{$resolved['model']}' supports at most {$caps['max_images']}.");
        }

        if (! empty($options['negative_prompt']) && ! $caps['supports_negative_prompt']) {
            throw new InvalidArgumentException("Model '{$resolved['model']}' does not support negative prompts.");
        }

        $startedAt = microtime(true);

        try {
            $images = $this->provider->generate([
                'api_key' => (string) $resolved['api_key'],
                'model' => $resolved['model'],
                'prompt' => $options['prompt'],
                'negative_prompt' => $options['negative_prompt'] ?? null,
                'aspect_ratio' => $aspectRatio,
                'count' => $count,
            ]);

            $durationMs = (int) round((microtime(true) - $startedAt) * 1000);

            $this->usageTracker->record(
                organization: $organization,
                brand: $brand,
                user: $actor,
                conversation: null,
                provider: $this->provider->providerKey(),
                model: $resolved['model'],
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
                    'provider_used' => $this->provider->providerKey(),
                    'model_used' => $resolved['model'],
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
            $durationMs = (int) round((microtime(true) - $startedAt) * 1000);
            $this->usageTracker->record(
                organization: $organization,
                brand: $brand,
                user: $actor,
                conversation: null,
                provider: $this->provider->providerKey(),
                model: $resolved['model'],
                inputTokens: 0,
                outputTokens: 0,
                durationMs: $durationMs,
                status: 'failed',
                errorDetails: $e->getMessage(),
            );

            throw $e;
        }
    }
}
