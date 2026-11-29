@extends('layouts.app')

@section('title', 'Analytics Reports')

@section('content')
<x-page-header
    eyebrow="{{ ($brand?->name ?? $organization->name) . ' · Phase 8' }}"
    title="Analytics Reports & Exports"
    subtitle="Generate snapshots of verified performance metrics and export CSV or print-ready PDF reports."
>
    <x-slot:actions>
        <a href="{{ route('analytics.index') }}" class="btn btn-outline btn-sm">Back to Analytics</a>
    </x-slot:actions>
</x-page-header>

<div class="grid gap-6 xl:grid-cols-[360px_minmax(0,1fr)]">
    <form method="POST" action="{{ route('analytics.reports.create') }}" class="card card-pad space-y-4 h-fit">
        @csrf
        <h2 class="text-base font-semibold text-white">Generate New Report</h2>
        <div>
            <label class="label">Report Title</label>
            <input type="text" name="title" required class="input" placeholder="e.g. Monthly Social Performance">
        </div>
        <div>
            <label class="label">Report Type</label>
            <select name="report_type" class="input">
                <option value="weekly">Weekly</option>
                <option value="monthly">Monthly</option>
                <option value="campaign">Campaign</option>
                <option value="platform">Platform</option>
                <option value="custom">Custom</option>
            </select>
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="label">Start Date</label>
                <input type="date" name="period_start" value="{{ now()->subDays(30)->toDateString() }}" required class="input">
            </div>
            <div>
                <label class="label">End Date</label>
                <input type="date" name="period_end" value="{{ now()->toDateString() }}" required class="input">
            </div>
        </div>
        <button type="submit" class="btn btn-primary w-full">Generate Report</button>
    </form>

    <div class="space-y-4">
        @forelse($reports as $report)
            <div class="card card-pad flex flex-wrap items-center justify-between gap-4">
                <div>
                    <div class="text-sm font-semibold text-white">{{ $report->title }}</div>
                    <div class="text-xs text-ink-400">
                        {{ ucfirst($report->report_type) }} · {{ $report->period_start->toDateString() }} to {{ $report->period_end->toDateString() }}
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('analytics.reports.csv', $report) }}" class="btn btn-outline btn-sm">Export CSV</a>
                    <a href="{{ route('analytics.reports.print', $report) }}" target="_blank" class="btn btn-primary btn-sm">Print / Save PDF</a>
                </div>
            </div>
        @empty
            <div class="card card-pad text-center py-12 text-ink-400 text-sm">
                No analytics reports generated yet.
            </div>
        @endforelse
    </div>
</div>
@endsection
