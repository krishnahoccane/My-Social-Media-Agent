<?php

namespace App\Services\Studio\Providers;

use App\Services\Studio\Contracts\ImageGenerationProviderInterface;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class CloudflareWorkersAiImageProvider implements ImageGenerationProviderInterface
{
    public function providerKey(): string
    {
        return 'cloudflare';
    }

    public function capabilities(?string $model = null): array
    {
        $model = $model ?: '@cf/black-forest-labs/flux-1-schnell';
        $models = config('ai.image_generation.supported_models', []);

        if (! isset($models[$model])) {
            throw new RuntimeException("Model '{$model}' is not configured for Cloudflare Workers AI.");
        }

        return [
            'supports_negative_prompt' => (bool) ($models[$model]['supports_negative_prompt'] ?? false),
            'supports_reference_image' => (bool) ($models[$model]['supports_reference_image'] ?? false),
            'aspect_ratios' => $models[$model]['aspect_ratios'] ?? ['1:1'],
            'max_images' => (int) ($models[$model]['max_images'] ?? 4),
        ];
    }

    public function generate(array $options): array
    {
        $accountId = trim((string) ($options['account_id'] ?? config('ai.image_generation.cloudflare.account_id') ?? ''));
        $apiToken = trim((string) ($options['api_token'] ?? $options['api_key'] ?? config('ai.image_generation.cloudflare.api_token') ?? ''));
        $model = (string) ($options['model'] ?? '@cf/black-forest-labs/flux-1-schnell');

        if ($accountId === '' || $apiToken === '') {
            throw new RuntimeException('Cloudflare Workers AI account ID or API token is not configured.');
        }

        $baseUrl = rtrim((string) config('ai.image_generation.cloudflare.base_url', 'https://api.cloudflare.com/client/v4'), '/');
        $timeout = (int) config('ai.providers.gemini.timeout_seconds', 60);
        [$width, $height] = $this->dimensionsForAspectRatio((string) ($options['aspect_ratio'] ?? '1:1'));
        $count = max(1, min(4, (int) ($options['count'] ?? 1)));

        $payload = [
            'prompt' => (string) $options['prompt'],
        ];

        if (str_contains($model, 'flux-1-schnell')) {
            $payload['steps'] = 4;
        } else {
            $payload['width'] = $width;
            $payload['height'] = $height;
        }

        if (! empty($options['negative_prompt']) && $this->capabilities($model)['supports_negative_prompt']) {
            $payload['negative_prompt'] = (string) $options['negative_prompt'];
        }

        $isMultipartModel = str_contains($model, 'flux-2-');
        $multipartFields = [];

        if ($isMultipartModel) {
            $multipartFields = [
                ['name' => 'prompt', 'contents' => (string) $options['prompt']],
                ['name' => 'width', 'contents' => (string) $width],
                ['name' => 'height', 'contents' => (string) $height],
            ];

            if (! empty($options['reference_image_base64'])) {
                $refBytes = base64_decode((string) $options['reference_image_base64'], true);
                if ($refBytes !== false && $refBytes !== '') {
                    $multipartFields[] = [
                        'name' => 'input_image_0',
                        'contents' => $refBytes,
                        'filename' => 'reference.png',
                    ];
                }
            }
        }

        $endpoint = "{$baseUrl}/accounts/{$accountId}/ai/run/{$model}";
        $results = [];

        for ($i = 0; $i < $count; $i++) {
            $pendingRequest = Http::timeout($timeout)
                ->withToken($apiToken)
                ->withOptions(['force_ip_resolve' => 'v4']);

            $response = $isMultipartModel
                ? $pendingRequest->asMultipart()->post($endpoint, $multipartFields)
                : $pendingRequest->post($endpoint, $payload);

            if ($response->failed()) {
                $errors = $response->json('errors');
                $msg = is_array($errors) && ! empty($errors[0]['message'])
                    ? (string) $errors[0]['message']
                    : ($response->json('error') ?? $response->body());
                throw new RuntimeException("Cloudflare Workers AI failed ({$response->status()}): {$msg}");
            }

            $contentType = strtolower((string) $response->header('Content-Type'));
            $bytes = '';
            $mimeType = 'image/png';

            if (str_contains($contentType, 'application/json')) {
                $base64 = (string) ($response->json('result.image') ?? '');
                if ($base64 === '') {
                    throw new RuntimeException('Cloudflare Workers AI returned an empty image payload.');
                }
                $bytes = (string) base64_decode($base64, true);
            } else {
                $bytes = $response->body();
                if (str_contains($contentType, 'jpeg') || str_contains($contentType, 'jpg')) {
                    $mimeType = 'image/jpeg';
                } elseif (str_contains($contentType, 'webp')) {
                    $mimeType = 'image/webp';
                }
            }

            if ($bytes === '') {
                throw new RuntimeException('Cloudflare Workers AI returned empty image bytes.');
            }

            $results[] = [
                'bytes' => $bytes,
                'mime_type' => $mimeType,
                'dimensions' => "{$width}x{$height}",
            ];
        }

        return $results;
    }

    /**
     * @return array{0: int, 1: int}
     */
    protected function dimensionsForAspectRatio(string $aspectRatio): array
    {
        return match ($aspectRatio) {
            '16:9' => [1280, 720],
            '9:16' => [720, 1280],
            '4:5' => [896, 1120],
            '3:2' => [1152, 768],
            default => [1024, 1024],
        };
    }
}
