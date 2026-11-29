@extends('layouts.app')

@section('title', 'Research Reports')
@section('page_title', 'Research Reports')

@section('content')
<x-ui.breadcrumbs :items="[
    ['label' => 'Overview', 'url' => route('dashboard')],
    ['label' => 'Research & Trends', 'url' => route('research.index')],
    ['label' => 'Reports'],
]" />

@if (! $activeBrand)
    <x-ui.empty-state icon="briefcase" title="No active brand selected" description="Select a brand to view its research report library." />
@else
    <x-ui.card title="Report Library — {{ $activeBrand->name }}" icon="file-text" class="mb-4">
        <form method="GET" action="{{ route('research.reports') }}" class="row g-2 align-items-end mb-3">
            <div class="col-md-5">
                <input type="search" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search reports...">
            </div>
            <div class="col-md-4">
                <select name="report_type" class="form-select form-select-sm">
                    <option value="">All Report Types</option>
                    @foreach (\App\Enums\ResearchReportType::cases() as $type)
                        <option value="{{ $type->value }}" @selected(request('report_type') === $type->value)>{{ $type->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-sm btn-primary w-100">Filter</button>
            </div>
        </form>

        @if ($reports->isEmpty())
            <x-ui.empty-state icon="file-text" title="No reports found" description="Generated industry, daily trend, and weekly reports will appear here." />
        @else
            <x-ui.table :headers="['Title', 'Type', 'Version', 'Drive Sync', 'Status', 'Actions']">
                @foreach ($reports as $report)
                    <tr>
                        <td class="fw-medium small">{{ $report->title }}</td>
                        <td class="small text-body-secondary">{{ $report->report_type->label() }}</td>
                        <td><span class="badge badge-glass-primary">v{{ $report->current_version }}</span></td>
                        <td><span class="badge badge-glass-secondary">{{ $report->drive_sync_status }}</span></td>
                        <td class="small text-capitalize">{{ $report->status }}</td>
                        <td><a href="{{ route('research.reports.show', $report) }}" class="btn btn-sm btn-outline-primary">Open</a></td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>
@endif
@endsection
