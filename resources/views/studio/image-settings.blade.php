@extends('layouts.app')

@section('title', 'Image Generation Settings')

@section('content')
<x-page-header
    eyebrow="Administration · AI Capabilities"
    title="Image Generation Provider"
    subtitle="Configure system-wide image generation provider credentials, capability flags, and model defaults."
>
    <x-slot:actions>
        <a href="{{ route('studio.index') }}" class="btn btn-outline btn-sm">Back to Studio</a>
    </x-slot:actions>
</x-page-header>

<div class="max-w-2xl">
    <form method="POST" action="{{ route('studio.image-settings.save') }}" class="card card-pad space-y-5">
        @csrf

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="label">Provider Name</label>
                <input type="text" name="name" value="{{ old('name', $setting?->name ?? 'Gemini Imagen') }}" required class="input">
                @error('name') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="label">Default Model (falls back across all configured models automatically)</label>
                <select name="default_model" class="input">
                    @foreach($models as $modelKey => $modelMeta)
                        <option value="{{ $modelKey }}" @selected(old('default_model', $setting?->default_model ?? config('ai.image_generation.default_model')) === $modelKey)>
                            {{ is_array($modelMeta) ? ($modelMeta['label'] ?? $modelKey) : $modelMeta }} ({{ $modelKey }})
                        </option>
                    @endforeach
                </select>
                @error('default_model') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <label class="label">Gemini API Key (optional override — encrypted at rest)</label>
            <input type="password" name="api_key" value="" class="input" placeholder="{{ $setting?->api_key ? '•••••••••••• (leave blank to keep existing)' : 'Uses active Gemini provider key if blank' }}">
            <p class="mt-1 text-xs text-ink-500">Leave blank to reuse your configured Gemini AI provider key or keep the saved key.</p>
            @error('api_key') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
        </div>

        <div class="border-t hairline pt-4 grid gap-4 sm:grid-cols-2">
            <div>
                <label class="label">Cloudflare Account ID</label>
                <input type="text" name="cloudflare_account_id" value="{{ old('cloudflare_account_id', $setting?->cloudflare_account_id) }}" class="input" placeholder="e.g. 9f3c... (or CLOUDFLARE_ACCOUNT_ID in .env)">
                @error('cloudflare_account_id') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="label">Cloudflare Workers AI API Token (encrypted at rest)</label>
                <input type="password" name="cloudflare_api_token" value="" class="input" placeholder="{{ $setting?->cloudflare_api_token ? '•••••••••••• (leave blank to keep existing)' : 'Uses CLOUDFLARE_API_TOKEN in .env if blank' }}">
                @error('cloudflare_api_token') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="label">Max Images Per Request</label>
                <input type="number" name="max_images_per_request" min="1" max="4" value="{{ old('max_images_per_request', $setting?->max_images_per_request ?? 4) }}" class="input">
                @error('max_images_per_request') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="label">Max File Size (MB)</label>
                <input type="number" name="max_file_size_mb" min="1" max="25" value="{{ old('max_file_size_mb', $setting?->max_file_size_mb ?? 10) }}" class="input">
                @error('max_file_size_mb') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="border-t hairline pt-4 space-y-3">
            <label class="flex items-center gap-3 text-sm text-ink-200 cursor-pointer">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $setting?->is_active ?? true)) class="rounded border-white/20 bg-ink-900 text-volt-400">
                <span>Enable AI image generation in Content Studio</span>
            </label>
        </div>

        <div class="pt-2 flex justify-end">
            <button type="submit" class="btn btn-primary">
                <x-icon name="save" class="size-4" /> Save Image Provider Settings
            </button>
        </div>
    </form>
</div>
@endsection
