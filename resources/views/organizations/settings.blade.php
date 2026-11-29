@extends('layouts.app')

@section('title', 'Organization Settings')

@section('content')
<x-page-header
    eyebrow="Administration · Organization"
    title="Organization"
    accent="settings"
    subtitle="Configure timezone, white-label theme overrides, and team access."
/>

<div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_420px]">
    <div class="card overflow-hidden">
        <div class="border-b hairline p-5 sm:p-6">
            <h2 class="text-base font-semibold text-white">Team members & roles</h2>
            <p class="mt-0.5 text-xs text-ink-400">Manage organization membership and permissions.</p>
        </div>
        <div class="card-pad">
            @livewire('organizations.organization-members-manager', ['organization' => $organization])
        </div>
    </div>

    <div class="card overflow-hidden">
        <div class="border-b hairline p-5 sm:p-6">
            <h2 class="text-base font-semibold text-white">General & white-label theme</h2>
            <p class="mt-0.5 text-xs text-ink-400">Customize brand colors and typography via themeCss().</p>
        </div>
        <div class="card-pad">
            <form method="POST" action="{{ route('organizations.update', $organization) }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="name" class="label">Organization name</label>
                    <input type="text" id="name" name="name" value="{{ old('name', $organization->name) }}" class="input" @disabled(! auth()->user()->can('update', $organization)) required>
                    @error('name') <p class="mt-1 text-xs text-coral-400">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="timezone" class="label">Timezone</label>
                        <select id="timezone" name="timezone" class="input" @disabled(! auth()->user()->can('update', $organization)) required>
                            @foreach ($timezones as $tz)
                                <option value="{{ $tz }}" @selected(old('timezone', $organization->timezone) === $tz)>{{ $tz }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="default_language" class="label">Default language</label>
                        <input type="text" id="default_language" name="settings[default_language]" value="{{ old('settings.default_language', $organization->settings['default_language'] ?? 'en') }}" class="input font-mono" @disabled(! auth()->user()->can('update', $organization))>
                    </div>
                </div>

                @php
                    $branding = $organization->settings['branding'] ?? [];
                @endphp
                <div class="border-t hairline pt-4">
                    <div class="eyebrow mb-3">White-label branding</div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="label">Primary color</label>
                            <input type="text" name="settings[branding][primary_color]" value="{{ old('settings.branding.primary_color', $branding['primary_color'] ?? '#7c5cff') }}" class="input font-mono" @disabled(! auth()->user()->can('update', $organization))>
                        </div>
                        <div>
                            <label class="label">Accent color</label>
                            <input type="text" name="settings[branding][accent_color]" value="{{ old('settings.branding.accent_color', $branding['accent_color'] ?? '#ff3fd2') }}" class="input font-mono" @disabled(! auth()->user()->can('update', $organization))>
                        </div>
                    </div>
                    <div class="mt-3">
                        <label class="label">Logo URL (optional)</label>
                        <input type="url" name="settings[branding][logo_url]" value="{{ old('settings.branding.logo_url', $branding['logo_url'] ?? '') }}" class="input" placeholder="https://..." @disabled(! auth()->user()->can('update', $organization))>
                    </div>
                </div>

                @can('update', $organization)
                    <button type="submit" class="btn btn-primary w-full">Save organization settings</button>
                @endcan
            </form>
        </div>
    </div>
</div>
@endsection
