@extends('layouts.app')

@section('title', $entry->title)

@section('content')
<x-page-header
    :eyebrow="$entry->brand->name . ' · ' . $entry->platform->label() . ' · rev ' . $entry->revision_number"
    :title="$entry->title"
    :subtitle="'Planned for ' . $entry->planned_publish_date->format('M d, Y') . ' at ' . $entry->planned_publish_time . ' (' . $entry->timezone . ')'"
>
    <x-slot:actions>
        @php($latestApproval = $entry->approvalSubmissions()->first())
        @if($latestApproval)
            <a href="{{ route('approvals.review', $latestApproval) }}" class="btn btn-outline btn-sm">
                <x-icon name="check-circle" class="size-3.5" /> Approval: {{ $latestApproval->status->label() }}
            </a>
        @else
            <form method="POST" action="{{ route('approvals.submit-calendar', $entry) }}" class="inline">
                @csrf
                <button type="submit" class="btn btn-outline btn-sm">
                    <x-icon name="send" class="size-3.5" /> Submit for Approval
                </button>
            </form>
        @endif
        <a href="{{ route('studio.from-calendar', $entry) }}" class="btn btn-primary btn-sm">
            <x-icon name="sparkles" class="size-3.5" /> Open in Content Studio
        </a>
        <button
            type="button"
            x-data
            @click="Livewire.dispatch('open-delete-calendar-entry', { entryId: {{ $entry->id }}, redirectToCalendar: true })"
            class="btn btn-outline btn-sm text-coral-400"
        >
            <x-icon name="trash" class="size-3.5" /> Delete
        </button>
        <a href="{{ route('content.calendar') }}" class="btn btn-outline btn-sm">Back to calendar</a>
    </x-slot:actions>
</x-page-header>

<div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
    <div class="space-y-4">
        <div class="card card-pad space-y-4">
            <div class="grid gap-4 sm:grid-cols-4 text-sm">
                <div><div class="text-xs text-ink-500">Platform</div><div class="mt-0.5 text-ink-100">{{ $entry->platform->label() }}</div></div>
                <div><div class="text-xs text-ink-500">Format</div><div class="mt-0.5 text-ink-100">{{ $entry->content_format->label() }}</div></div>
                <div><div class="text-xs text-ink-500">Objective</div><div class="mt-0.5 text-ink-100">{{ $entry->primary_objective->label() }}</div></div>
                <div><div class="text-xs text-ink-500">Status</div><div class="mt-0.5"><span class="badge {{ \App\Support\UiHelper::statusBadgeClass($entry->planning_status->value) }}">{{ $entry->planning_status->label() }}</span></div></div>
            </div>
            <div class="border-t hairline pt-4">
                <div class="eyebrow mb-1">Content idea</div>
                <p class="text-sm text-ink-200">{{ $entry->content_idea ?: '—' }}</p>
            </div>
            <div>
                <div class="eyebrow mb-1">Creative brief</div>
                <p class="text-sm text-ink-200">{{ $entry->creative_brief ?: '—' }}</p>
            </div>
            @if ($entry->strategic_reason)
                <x-notice tone="volt" title="Strategic rationale:">{{ $entry->strategic_reason }}</x-notice>
            @endif
        </div>
    </div>

    <div class="card card-pad">
        <h2 class="text-base font-semibold text-white mb-4">Revision history</h2>
        <ol class="space-y-4 border-l border-white/[0.08] pl-5">
            @foreach ($entry->revisions as $rev)
                <li class="relative">
                    <span class="absolute -left-[25px] top-1.5 size-2.5 rounded-full bg-volt-500 ring-4 ring-ink-900"></span>
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-mono text-xs font-semibold text-white">Revision #{{ $rev->revision_number }}</span>
                        @if ($rev->revision_number !== $entry->revision_number)
                            <form method="POST" action="{{ route('content.calendar.entry.restore', [$entry, $rev]) }}">
                                @csrf
                                <button type="submit" class="text-xs text-volt-300 hover:text-white">Restore</button>
                            </form>
                        @endif
                    </div>
                    <div class="text-xs text-ink-300">{{ $rev->change_summary }}</div>
                    <div class="mt-0.5 font-mono text-[10px] text-ink-500">
                        {{ $rev->created_at?->format('M d, Y H:i') }} · {{ $rev->changedBy?->name ?? 'System' }}
                    </div>
                </li>
            @endforeach
        </ol>
    </div>
</div>

<livewire:content.delete-calendar-entry-modal />
@endsection
