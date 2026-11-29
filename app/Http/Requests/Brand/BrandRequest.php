<?php

namespace App\Http\Requests\Brand;

use Illuminate\Foundation\Http\FormRequest;

class BrandRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'website' => ['nullable', 'url', 'max:255'],
            'industry' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'timezone' => ['required', 'string', 'timezone'],
            'business_overview' => ['nullable', 'string', 'max:5000'],
            'target_audience' => ['nullable', 'string', 'max:5000'],
            'brand_personality' => ['nullable', 'string', 'max:3000'],
            'communication_tone' => ['nullable', 'string', 'max:3000'],
            'marketing_objectives' => ['nullable', 'string', 'max:3000'],
            'preferred_languages_input' => ['nullable', 'string', 'max:500'],
            'content_preferences_input' => ['nullable', 'string', 'max:1000'],
            'restricted_topics_input' => ['nullable', 'string', 'max:1000'],
            'custom_ai_instructions' => ['nullable', 'string', 'max:5000'],
            'logo' => ['nullable', 'image', 'max:2048'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
