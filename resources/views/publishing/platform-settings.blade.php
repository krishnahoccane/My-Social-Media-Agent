@extends('layouts.app')

@section('title', 'Social Platform App Settings')

@section('content')
<x-page-header
    eyebrow="Super Administrator · OAuth & APIs"
    title="Social Platform App Configuration"
    subtitle="Configure encrypted OAuth client credentials, API versions, and webhook secrets per social platform."
>
    <x-slot:actions>
        <a href="{{ route('publishing.index') }}" class="btn btn-outline btn-sm">Back to Publishing</a>
    </x-slot:actions>
</x-page-header>

<div class="grid gap-6 lg:grid-cols-2">
    @foreach($platforms as $platform)
        @php($setting = $settings->get($platform->value))
        @php($cap = $capabilities[$platform->value] ?? null)
        <form method="POST" action="{{ route('publishing.platform-settings.save') }}" class="card card-pad space-y-4">
            @csrf
            <input type="hidden" name="platform" value="{{ $platform->value }}">

            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-base font-semibold text-white">{{ $platform->label() }}</h2>
                    <p class="text-xs text-ink-400">{{ $cap['notes'] ?? 'Configure OAuth credentials to enable connections.' }}</p>
                </div>
                <span class="badge {{ $setting?->is_enabled ? 'badge-mint' : 'badge-ink' }}">
                    {{ $setting?->is_enabled ? 'Enabled' : 'Disabled' }}
                </span>
            </div>

            @if($cap)
                <div class="flex flex-wrap gap-1.5 text-[11px]">
                    @foreach($cap['supported_formats'] ?? [] as $fmt)
                        <span class="badge badge-ink">{{ $fmt }}</span>
                    @endforeach
                </div>
            @endif

            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label class="label">Client / App ID</label>
                    <input type="text" name="client_id" class="input text-xs" placeholder="{{ $setting?->client_id ? '•••••••• (saved)' : 'Enter Client ID' }}">
                </div>
                <div>
                    <label class="label">Client Secret</label>
                    <input type="password" name="client_secret" class="input text-xs" placeholder="{{ $setting?->client_secret ? '•••••••• (saved)' : 'Enter Client Secret' }}">
                </div>
            </div>

            <div class="grid gap-3 sm:grid-cols-3">
                <div>
                    <label class="label">API Version</label>
                    <input type="text" name="api_version" value="{{ $setting?->api_version ?? ($cap['api_version'] ?? '') }}" class="input text-xs">
                </div>
                <div>
                    <label class="label">Max Retries</label>
                    <input type="number" name="max_retries" min="0" max="10" value="{{ $setting?->max_retries ?? 3 }}" class="input text-xs">
                </div>
                <div>
                    <label class="label">Max Media (MB)</label>
                    <input type="number" name="max_media_size_mb" min="1" max="500" value="{{ $setting?->max_media_size_mb ?? 50 }}" class="input text-xs">
                </div>
            </div>

            <div>
                <label class="label">Webhook Secret (optional)</label>
                <input type="password" name="webhook_secret" class="input text-xs" placeholder="{{ $setting?->webhook_secret ? '•••••••• (saved)' : 'HMAC-SHA256 secret' }}">
            </div>

            <div class="flex items-center justify-between pt-2 border-t hairline">
                <label class="flex items-center gap-2 text-xs text-ink-200 cursor-pointer">
                    <input type="hidden" name="is_enabled" value="0">
                    <input type="checkbox" name="is_enabled" value="1" @checked($setting?->is_enabled ?? false) class="rounded border-white/20 bg-surface-900">
                    <span>Enable {{ $platform->label() }}</span>
                </label>
                <button type="submit" class="btn btn-primary btn-sm">Save</button>
            </div>
        </form>
    @endforeach
</div>
@endsection
