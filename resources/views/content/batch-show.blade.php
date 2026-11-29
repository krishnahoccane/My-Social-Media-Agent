@extends('layouts.app')

@section('title', 'Batch ' . $batch->publishing_period_key)

@section('content')
<x-page-header
    :eyebrow="$batch->brand->name . ' · Batch ' . $batch->batch_number"
    :title="$batch->publishing_period_key"
    :subtitle="'Publishing window: ' . $batch->publishing_starts_at->format('M d, Y') . ' – ' . $batch->publishing_ends_at->format('M d, Y') . ' (' . $batch->timezone . ')'"
>
    <x-slot:actions>
        <form method="POST" action="{{ route('content.batches.sync-drive', $batch) }}">
            @csrf
            <button type="submit" class="btn btn-outline btn-sm">
                <x-icon name="hard-drive" class="size-3.5" /> Export to Drive
            </button>
        </form>
        <a href="{{ route('content.calendar') }}" class="btn btn-primary btn-sm">
            <x-icon name="calendar" class="size-3.5" /> Open Calendar
        </a>
    </x-slot:actions>
</x-page-header>

<div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
    <div class="space-y-4">
        <div class="card overflow-hidden">
            <div class="border-b hairline p-5 sm:p-6">
                <h2 class="text-base font-semibold text-white">Planned entries ({{ $batch->entries->count() }} / {{ $batch->target_post_count }})</h2>
            </div>
            @if ($batch->entries->isEmpty())
                <div class="card-pad">
                    <x-empty-state icon="calendar" title="No entries in this batch yet" description="Create entries manually or use the AI Plan Generator in Content Calendar." />
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Title</th>
                                <th>Platform</th>
                                <th>Pillar</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($batch->entries as $entry)
                                <tr>
                                    <td class="font-mono text-xs text-ink-300">{{ $entry->planned_publish_date->format('M d') }} {{ $entry->planned_publish_time }}</td>
                                    <td class="font-medium text-white">
                                        <a href="{{ route('content.calendar.entry', $entry) }}" class="hover:text-volt-300">{{ $entry->title }}</a>
                                    </td>
                                    <td class="text-xs text-ink-300">{{ $entry->platform->label() }}</td>
                                    <td class="text-xs text-ink-400">{{ $entry->pillar?->name ?? '—' }}</td>
                                    <td><span class="badge {{ \App\Support\UiHelper::statusBadgeClass($entry->planning_status->value) }}">{{ $entry->planning_status->label() }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="space-y-4">
        <div class="card card-pad space-y-4">
            <div class="flex items-center justify-between">
                <span class="eyebrow">Stage boundaries</span>
                <span class="badge {{ \App\Support\UiHelper::statusBadgeClass($batch->status->value) }}">{{ $batch->status->label() }}</span>
            </div>
            <div class="space-y-2.5 text-xs">
                <div class="flex justify-between"><span class="text-ink-400">Preparation</span><span class="font-mono text-ink-200">{{ $batch->preparation_starts_at->format('M d') }} – {{ $batch->preparation_ends_at->format('M d') }}</span></div>
                <div class="flex justify-between"><span class="text-ink-400">Initial approval</span><span class="font-mono text-ink-200">{{ $batch->initial_approval_starts_at->format('M d') }} – {{ $batch->initial_approval_ends_at->format('M d') }}</span></div>
                <div class="flex justify-between"><span class="text-ink-400">Finalization</span><span class="font-mono text-ink-200">{{ $batch->finalization_starts_at->format('M d') }} – {{ $batch->finalization_ends_at->format('M d') }}</span></div>
                <div class="flex justify-between"><span class="text-ink-400">Publishing</span><span class="font-mono text-white">{{ $batch->publishing_starts_at->format('M d') }} – {{ $batch->publishing_ends_at->format('M d') }}</span></div>
            </div>
            <div class="border-t hairline pt-3 flex items-center gap-3">
                <x-chart.donut :percent="$batch->completionPercentage()" />
                <div>
                    <div class="font-mono text-lg font-semibold text-white">{{ $batch->completionPercentage() }}%</div>
                    <div class="text-xs text-ink-400">Planning completion</div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
