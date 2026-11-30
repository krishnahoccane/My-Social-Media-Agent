@extends('layouts.app')

@section('title', $brand->name)
@section('page_title', $brand->name)

@section('content')
<x-ui.breadcrumbs :items="[
    ['label' => 'Dashboard', 'url' => route('dashboard')],
    ['label' => 'Brands', 'url' => route('brands.index')],
    ['label' => $brand->name],
]" />

<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <div>
        <div class="flex items-center gap-2.5">
            <h1 class="text-xl font-semibold text-white">{{ $brand->name }}</h1>
            <span class="badge {{ $brand->is_active ? 'badge-mint' : 'badge-ink' }}">
                {{ $brand->is_active ? 'Active' : 'Inactive' }}
            </span>
        </div>
        <div class="mt-1 text-xs text-ink-400">
            {{ $brand->industry ?: 'No industry' }} · {{ $brand->timezone }}
            @if ($brand->website)
                · <a href="{{ $brand->website }}" target="_blank" rel="noopener" class="text-volt-300 hover:underline">{{ $brand->website }}</a>
            @endif
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        @can('update', $brand)
            <a href="{{ route('brands.edit', $brand) }}" class="btn btn-outline btn-sm">
                <i data-lucide="edit-3" class="size-3.5"></i> Edit Brand
            </a>
        @endcan
        @can('delete', $brand)
            <form method="POST" action="{{ route('brands.destroy', $brand) }}" onsubmit="return confirm('Archive this brand?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger btn-sm">Archive</button>
            </form>
        @endcan
    </div>
</div>

<div class="grid gap-6 lg:grid-cols-2 mb-6">
    <x-ui.card title="Brand Profile & Voice" icon="sparkles">
        <dl class="divide-y divide-white/[0.06] text-sm">
            <div class="py-3 first:pt-0 grid gap-1 sm:grid-cols-3 sm:gap-4">
                <dt class="text-xs font-medium text-ink-400">Overview</dt>
                <dd class="sm:col-span-2 text-ink-200 leading-relaxed">{{ $brand->business_overview ?: '—' }}</dd>
            </div>

            <div class="py-3 grid gap-1 sm:grid-cols-3 sm:gap-4">
                <dt class="text-xs font-medium text-ink-400">Target Audience</dt>
                <dd class="sm:col-span-2 text-ink-200 leading-relaxed">{{ $brand->target_audience ?: '—' }}</dd>
            </div>

            <div class="py-3 grid gap-1 sm:grid-cols-3 sm:gap-4">
                <dt class="text-xs font-medium text-ink-400">Personality</dt>
                <dd class="sm:col-span-2 text-ink-200 leading-relaxed">{{ $brand->brand_personality ?: '—' }}</dd>
            </div>

            <div class="py-3 grid gap-1 sm:grid-cols-3 sm:gap-4">
                <dt class="text-xs font-medium text-ink-400">Tone</dt>
                <dd class="sm:col-span-2 text-ink-200 leading-relaxed">{{ $brand->communication_tone ?: '—' }}</dd>
            </div>

            <div class="py-3 grid gap-1 sm:grid-cols-3 sm:gap-4">
                <dt class="text-xs font-medium text-ink-400">Objectives</dt>
                <dd class="sm:col-span-2 text-ink-200 leading-relaxed">{{ $brand->marketing_objectives ?: '—' }}</dd>
            </div>

            <div class="py-3 grid gap-1 sm:grid-cols-3 sm:gap-4">
                <dt class="text-xs font-medium text-ink-400">Languages</dt>
                <dd class="sm:col-span-2 text-ink-200">{{ !empty($brand->preferred_languages) ? implode(', ', $brand->preferred_languages) : '—' }}</dd>
            </div>

            <div class="py-3 last:pb-0 grid gap-1 sm:grid-cols-3 sm:gap-4">
                <dt class="text-xs font-medium text-ink-400">Restricted Topics</dt>
                <dd class="sm:col-span-2 text-ink-200">{{ !empty($brand->restricted_topics) ? implode(', ', $brand->restricted_topics) : 'None' }}</dd>
            </div>
        </dl>
    </x-ui.card>

    <x-ui.card title="Google Drive Folders" icon="hard-drive" class="h-fit">
        <x-slot:actions>
            <a href="{{ route('integrations.google-drive.index') }}" class="btn btn-outline btn-sm">Drive Settings</a>
        </x-slot:actions>
        @if ($brand->googleDriveFolders->isEmpty())
            <x-ui.empty-state
                icon="folder"
                title="No Drive folders provisioned"
                description="Connect Google Drive in your organization settings to provision brand folders."
            />
        @else
            <ul class="divide-y divide-white/[0.06]">
                @foreach ($brand->googleDriveFolders as $folder)
                    <li class="py-2.5 flex items-center justify-between gap-2 text-sm">
                        <span class="text-ink-200">{{ $folder->name }}</span>
                        <span class="badge badge-ink">{{ $folder->folder_type }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-ui.card>
</div>

@livewire('brands.brand-knowledge-manager', ['brand' => $brand])
@endsection
