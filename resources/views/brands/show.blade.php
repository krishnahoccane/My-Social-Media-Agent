@extends('layouts.app')

@section('title', $brand->name)
@section('page_title', $brand->name)

@section('content')
<x-ui.breadcrumbs :items="[
    ['label' => 'Dashboard', 'url' => route('dashboard')],
    ['label' => 'Brands', 'url' => route('brands.index')],
    ['label' => $brand->name],
]" />

<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <div class="d-flex align-items-center gap-2">
            <h1 class="h4 fw-bold mb-0">{{ $brand->name }}</h1>
            <span class="badge {{ $brand->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">
                {{ $brand->is_active ? 'Active' : 'Inactive' }}
            </span>
        </div>
        <div class="text-body-secondary small">
            {{ $brand->industry ?: 'No industry' }} • {{ $brand->timezone }}
            @if ($brand->website) • <a href="{{ $brand->website }}" target="_blank" rel="noopener">{{ $brand->website }}</a> @endif
        </div>
    </div>

    <div class="d-flex flex-wrap gap-2">
        @can('update', $brand)
            <a href="{{ route('brands.edit', $brand) }}" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1">
                <i data-lucide="edit-3"></i> Edit Brand
            </a>
        @endcan
        @can('delete', $brand)
            <form method="POST" action="{{ route('brands.destroy', $brand) }}" onsubmit="return confirm('Archive this brand?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-sm btn-outline-danger">Archive</button>
            </form>
        @endcan
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <x-ui.card title="Brand Profile & Voice" icon="sparkles">
            <dl class="row mb-0 small g-2">
                <dt class="col-sm-4 text-body-secondary">Overview</dt>
                <dd class="col-sm-8">{{ $brand->business_overview ?: '—' }}</dd>

                <dt class="col-sm-4 text-body-secondary">Target Audience</dt>
                <dd class="col-sm-8">{{ $brand->target_audience ?: '—' }}</dd>

                <dt class="col-sm-4 text-body-secondary">Personality</dt>
                <dd class="col-sm-8">{{ $brand->brand_personality ?: '—' }}</dd>

                <dt class="col-sm-4 text-body-secondary">Tone</dt>
                <dd class="col-sm-8">{{ $brand->communication_tone ?: '—' }}</dd>

                <dt class="col-sm-4 text-body-secondary">Objectives</dt>
                <dd class="col-sm-8">{{ $brand->marketing_objectives ?: '—' }}</dd>

                <dt class="col-sm-4 text-body-secondary">Languages</dt>
                <dd class="col-sm-8">{{ !empty($brand->preferred_languages) ? implode(', ', $brand->preferred_languages) : '—' }}</dd>

                <dt class="col-sm-4 text-body-secondary">Restricted Topics</dt>
                <dd class="col-sm-8">{{ !empty($brand->restricted_topics) ? implode(', ', $brand->restricted_topics) : 'None' }}</dd>
            </dl>
        </x-ui.card>
    </div>

    <div class="col-lg-6">
        <x-ui.card title="Google Drive Folders" icon="hard-drive">
            <x-slot:actions>
                <a href="{{ route('integrations.google-drive.index') }}" class="btn btn-sm btn-outline-secondary">Drive Settings</a>
            </x-slot:actions>
            @if ($brand->googleDriveFolders->isEmpty())
                <x-ui.empty-state
                    icon="folder"
                    title="No Drive folders provisioned"
                    description="Connect Google Drive in your organization settings to provision brand folders."
                />
            @else
                <ul class="list-group list-group-flush">
                    @foreach ($brand->googleDriveFolders as $folder)
                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center small">
                            <span>{{ $folder->name }}</span>
                            <span class="badge text-bg-light border">{{ $folder->folder_type }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>
    </div>
</div>

<x-ui.card title="Brand Knowledge Base" subtitle="Manage isolated products, services, and brand guidelines." icon="book-open">
    @livewire('brands.brand-knowledge-manager', ['brand' => $brand])
</x-ui.card>
@endsection
