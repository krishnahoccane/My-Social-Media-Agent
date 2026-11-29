@extends('layouts.app')

@section('title', $task->title)
@section('page_title', 'Research Task Details')

@section('content')
<x-ui.breadcrumbs :items="[
    ['label' => 'Overview', 'url' => route('dashboard')],
    ['label' => 'Research & Trends', 'url' => route('research.index')],
    ['label' => $task->title],
]" />

<x-ui.page-header
    :title="$task->title"
    :subtitle="$task->brand->name . ' • Type: ' . $task->task_type . ' • Sources: ' . $task->source_count"
    :badge="$task->status->label()"
/>

@if ($task->error_message)
    <div class="alert alert-danger small mb-4">{{ $task->error_message }}</div>
@endif

<div class="row g-4">
    <div class="col-lg-6">
        <x-ui.card title="Findings ({{ $task->findings->count() }})" icon="search">
            @forelse ($task->findings as $finding)
                <div class="glass-panel p-3 mb-2 small">
                    <div class="fw-semibold">{{ $finding->title }}</div>
                    <p class="mb-1 text-body-secondary">{{ $finding->summary }}</p>
                    <span class="badge badge-glass-secondary">{{ $finding->is_ai_interpretation ? 'AI Interpretation' : 'Observed Fact' }}</span>
                </div>
            @empty
                <div class="small text-body-secondary">No structured findings recorded.</div>
            @endforelse
        </x-ui.card>
    </div>

    <div class="col-lg-6">
        <x-ui.card title="Collected Sources ({{ $task->sources->count() }})" icon="link">
            @forelse ($task->sources as $source)
                <div class="glass-panel p-3 mb-2 small">
                    <div class="d-flex justify-content-between gap-2">
                        <a href="{{ $source->canonical_url }}" target="_blank" rel="noopener" class="fw-semibold text-truncate">{{ $source->title }}</a>
                        <span class="badge badge-glass-secondary">{{ $source->verification_status }}</span>
                    </div>
                    <div class="text-body-secondary">{{ $source->domain }}</div>
                </div>
            @empty
                <div class="small text-body-secondary">No sources recorded.</div>
            @endforelse
        </x-ui.card>
    </div>
</div>
@endsection
