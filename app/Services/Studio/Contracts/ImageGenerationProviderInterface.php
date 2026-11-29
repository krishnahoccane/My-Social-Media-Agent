<?php

namespace App\Services\Studio\Contracts;

interface ImageGenerationProviderInterface
{
    public function providerKey(): string;

    /**
     * @return array{
     *   supports_negative_prompt: bool,
     *   supports_reference_image: bool,
     *   aspect_ratios: list<string>,
     *   max_images: int
     * }
     */
    public function capabilities(?string $model = null): array;

    /**
     * @param  array{
     *   api_key: string,
     *   model: string,
     *   prompt: string,
     *   negative_prompt?: ?string,
     *   aspect_ratio?: string,
     *   count?: int,
     *   reference_image_base64?: ?string,
     *   reference_mime_type?: ?string
     * }  $options
     * @return list<array{bytes: string, mime_type: string, dimensions?: ?string}>
     */
    public function generate(array $options): array;
}
