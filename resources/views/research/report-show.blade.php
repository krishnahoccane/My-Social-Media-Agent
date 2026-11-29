@extends('layouts.app')

@section('title', $report->title)
@section('page_title', 'Research Report')

@section('content')
<x-ui.breadcrumbs :items="[
    ['label' => 'Overview', 'url' => route('dashboard')],
    ['label' => 'Research Reports', 'url' => route('research.reports')],
    ['label' => $report->title],
]" />

<x-ui.page-header
    :title="$report->title"
    :subtitle="$report->brand->name . ' • ' . $report->report_type->label() . ' • Version ' . $report->current_version"
    :badge="$report->drive_sync_status === 'synced' ? 'Synced to Drive' : 'Saved in MySQL'"
>
    <x-slot:actions>
        <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-secondary">Print / PDF</button>
        <form method="POST" action="{{ route('research.reports.sync-drive', $report) }}">
            @csrf
            <button type="submit" class="btn btn-sm btn-primary">Save to Google Drive</button>
        </form>
        <form method="POST" action="{{ route('research.reports.archive', $report) }}">
            @csrf
            <button type="submit" class="btn btn-sm btn-outline-danger">Archive</button>
        </form>
    </x-slot:actions>
</x-ui.page-header>

<div class="row g-4">
    <div class="col-lg-8">
        <x-ui.card title="Executive Summary" icon="file-text" class="mb-4">
            <p class="small mb-0">{{ $latestVersion?->executive_summary }}</p>
        </x-ui.card>

        <x-ui.card title="Key Findings & Opportunities" icon="lightbulb" class="mb-4">
            <div class="row g-3 small">
                <div class="col-md-6">
                    <strong>Key Findings</strong>
                    <ul class="ps-3">@foreach ($latestVersion?->key_findings ?? [] as $f) <li>{{ $f }}</li> @endforeach</ul>
                </div>
                <div class="col-md-6">
                    <strong>Opportunities</strong>
                    <ul class="ps-3">@foreach ($latestVersion?->opportunities ?? [] as $o) <li>{{ $o }}</li> @endforeach</ul>
                </div>
            </div>
        </x-ui.card>

        <x-ui.card title="Sources & Citations" icon="link">
            @if (empty($latestVersion?->sources))
                <div class="small text-body-secondary">No external URLs attached to this version.</div>
            @else
                <ul class="ps-3 mb-0 small">
                    @foreach ($latestVersion->sources as $src)
                        <li><a href="{{ $src['url'] ?? '#' }}" target="_blank" rel="noopener">{{ $src['title'] ?? $src['url'] }}</a></li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>
    </div>

    <div class="col-lg-4">
        <x-ui.card title="Version History" icon="history">
            <div class="d-flex flex-column gap-2">
                @foreach ($report->versions as $ver)
                    <div class="glass-panel p-2 px-3 small">
                        <div class="fw-semibold">Version {{ $ver->version_number }}</div>
                        <div class="text-body-secondary">{{ $ver->researched_at?->format('M j, Y H:i') }}</div>
                    </div>
                @endforeach
            </div>
        </x-ui.card>
    </div>
</div>
@endsection
