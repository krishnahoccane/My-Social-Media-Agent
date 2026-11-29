<?php

namespace App\Http\Requests\Organization;

use Illuminate\Foundation\Http\FormRequest;

class UpdateOrganizationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $organization = $this->route('organization');

        return $organization && $this->user()?->can('update', $organization);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'timezone' => ['required', 'string', 'timezone'],
            'settings' => ['nullable', 'array'],
            'settings.default_language' => ['nullable', 'string', 'max:16'],
            'settings.require_approval' => ['nullable', 'boolean'],
            'settings.branding' => ['nullable', 'array'],
            'settings.branding.primary_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'settings.branding.accent_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'settings.branding.font_sans' => ['nullable', 'string', 'max:64'],
            'settings.branding.font_serif' => ['nullable', 'string', 'max:64'],
            'settings.branding.font_mono' => ['nullable', 'string', 'max:64'],
            'settings.branding.logo_url' => ['nullable', 'url', 'max:500'],
            'settings.branding.favicon_url' => ['nullable', 'url', 'max:500'],
        ];
    }
}
