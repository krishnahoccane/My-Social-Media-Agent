<?php

namespace App\Services\Studio\Providers;

use App\Services\Studio\Contracts\ImageGenerationProviderInterface;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiImageGenerationProvider implements ImageGenerationProviderInterface
{
    public function providerKey(): string
    {
        return 'gemini_imagen';
    }

    public function capabilities(?string $model = null): array
    {
        $model = $model ?: (string) config('ai.image_generation.default_model', 'imagen-3.0-generate-002');
        $models = config('ai.image_generation.supported_models', []);

        if (! isset($models[$model])) {
            throw new RuntimeException("Model '{$model}' is not configured for image generation.");
        }

        return [
            'supports_negative_prompt' => (bool) ($models[$model]['supports_negative_prompt'] ?? false),
            'supports_reference_image' => (bool) ($models[$model]['supports_reference_image'] ?? false),
            'aspect_ratios' => $models[$model]['aspect_ratios'] ?? ['1:1'],
            'max_images' => (int) ($models[$model]['max_images'] ?? 1),
        ];
    }

    public function generate(array $options): array
    {
        $apiKey = $options['api_key'] ?? '';
        $model = $options['model'] ?? (string) config('ai.image_generation.default_model');

        if ($apiKey === '') {
            throw new RuntimeException('Image generation API key is not configured.');
        }

        $baseUrl = rtrim((string) config('ai.providers.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $timeout = (int) config('ai.providers.gemini.timeout_seconds', 60);

        if (str_starts_with($model, 'imagen-')) {
            $response = Http::timeout($timeout)
                ->withHeaders(['x-goog-api-key' => $apiKey])
                ->withOptions(['force_ip_resolve' => 'v4'])
                ->acceptJson()
                ->post("{$baseUrl}/models/{$model}:predict", [
                    'instances' => [['prompt' => $options['prompt']]],
                    'parameters' => array_filter([
                        'sampleCount' => (int) ($options['count'] ?? 1),
                        'aspectRatio' => $options['aspect_ratio'] ?? '1:1',
                        'negativePrompt' => $options['negative_prompt'] ?? null,
                    ]),
                ]);

            if ($response->failed()) {
                $msg = $response->json('error.message') ?? $response->body();
                throw new RuntimeException("Image generation failed ({$response->status()}): {$msg}");
            }

            $predictions = $response->json('predictions') ?? [];
            $results = [];
            foreach ($predictions as $pred) {
                if (! empty($pred['bytesBase64Encoded'])) {
                    $results[] = [
                        'bytes' => (string) base64_decode((string) $pred['bytesBase64Encoded']),
                        'mime_type' => (string) ($pred['mimeType'] ?? 'image/png'),
                        'dimensions' => null,
                    ];
                }
            }

            if ($results === []) {
                throw new RuntimeException("Model '{$model}' returned no images.");
            }

            return $results;
        }

        // Gemini native image generation model (e.g. gemini-2.5-flash-image)
        $parts = [['text' => $options['prompt']]];
        if (! empty($options['reference_image_base64'])) {
            $parts[] = [
                'inlineData' => [
                    'mimeType' => $options['reference_mime_type'] ?? 'image/png',
                    'data' => $options['reference_image_base64'],
                ],
            ];
        }

        $response = Http::timeout($timeout)
            ->withHeaders(['x-goog-api-key' => $apiKey])
            ->withOptions(['force_ip_resolve' => 'v4'])
            ->acceptJson()
            ->post("{$baseUrl}/models/{$model}:generateContent", [
                'contents' => [['role' => 'user', 'parts' => $parts]],
            ]);

        if ($response->failed()) {
            $msg = $response->json('error.message') ?? $response->body();
            throw new RuntimeException("Image generation failed ({$response->status()}): {$msg}");
        }

        $resParts = $response->json('candidates.0.content.parts') ?? [];
        $results = [];
        foreach ($resParts as $part) {
            if (! empty($part['inlineData']['data'])) {
                $results[] = [
                    'bytes' => (string) base64_decode((string) $part['inlineData']['data']),
                    'mime_type' => (string) ($part['inlineData']['mimeType'] ?? 'image/png'),
                    'dimensions' => null,
                ];
            }
        }

        if ($results === []) {
            throw new RuntimeException("Model '{$model}' returned no image data.");
        }

        return $results;
    }
}
