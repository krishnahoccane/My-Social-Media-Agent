<?php

return [
    'default_provider' => env('AI_DEFAULT_PROVIDER', 'gemini'),

    'providers' => [
        'gemini' => [
            'driver' => 'gemini',
            'api_key' => env('GEMINI_API_KEY'),
            'base_url' => env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),
            'default_model' => env('GEMINI_DEFAULT_MODEL', 'gemini-3.8-flash'),
            'fallback_models' => [
                'gemini-3.8-flash',
                'gemini-3-flash-preview',
                'gemini-flash-latest',
                'gemini-3.1-pro-preview',
                'gemini-3.8-pro',
            ],
            'timeout_seconds' => (int) env('AI_REQUEST_TIMEOUT', 60),
            'max_retries' => (int) env('AI_MAX_RETRIES', 2),
            'retry_wait_seconds' => (int) env('AI_RETRY_WAIT_SECONDS', 30),
            'max_wait_cycles' => (int) env('AI_MAX_WAIT_CYCLES', 6),
        ],
    ],

    'context' => [
        'max_history_messages' => (int) env('AI_MAX_HISTORY_MESSAGES', 20),
        'max_memories' => (int) env('AI_MAX_MEMORIES', 15),
        'max_context_characters' => (int) env('AI_MAX_CONTEXT_CHARACTERS', 24000),
    ],

    'image_generation' => [
        'default_provider' => env('AI_IMAGE_PROVIDER', 'gemini_imagen'),
        'default_model' => env('AI_IMAGE_MODEL', 'imagen-3.0-generate-002'),
        'supported_models' => [
            'imagen-3.0-generate-002' => [
                'label' => 'Imagen 3 (Google)',
                'supports_negative_prompt' => true,
                'supports_reference_image' => false,
                'aspect_ratios' => ['1:1', '4:5', '9:16', '16:9', '3:2'],
                'max_images' => 4,
            ],
            'gemini-2.5-flash-image' => [
                'label' => 'Gemini 2.5 Flash Image',
                'supports_negative_prompt' => false,
                'supports_reference_image' => true,
                'aspect_ratios' => ['1:1', '4:5', '9:16', '16:9', '3:2'],
                'max_images' => 1,
            ],
        ],
        'max_file_size_mb' => 10,
    ],
];
