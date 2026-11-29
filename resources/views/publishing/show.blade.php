@extends('layouts.app')

@section('title', 'Publishing Job #' . $job->id)

@section('content')
<x-page-header
    eyebrow="{{ $job->brand->name . ' · Publishing Job #' . $job->id }}"
    :title="$job->snapshot->title ?? 'Publishing Job'"
    subtitle="Scheduled for {{ $job->scheduled_at_utc->copy()->setTimezone($job->timezone)->format('M d, Y H:i') }} ({{ $job->timezone }})"
>
    <x-slot:actions>
        <span class="badge {{ \App\Support\UiHelper::statusBadgeClass($job->status->value) }}">
            {{ $job->status->label() }}
        </span>
        @if(!$job->status->isTerminal())
            <form method="POST" action="{{ route('publishing.cancel', $job) }}" class="inline">
                @csrf
                <button type="submit" class="btn btn-outline btn-sm text-coral-400">Cancel Scheduled Job</button>
            </form>
        @endif
        <a href="{{ route('publishing.index') }}" class="btn btn-outline btn-sm">Back to Publishing</a>
    </x-slot:actions>
</x-page-header>

<div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
    <div class="space-y-4">
        <h2 class="text-base font-semibold text-white">Destinations & Attempt History</h2>
        @foreach($job->destinations as $dest)
            <div class="card card-pad space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <div class="text-sm font-semibold text-white">
                            {{ $dest->platform->label() }} · {{ $dest->socialAccount->account_name }}
                        </div>
                        <div class="text-xs text-ink-500">Idempotency: {{ $dest->idempotency_key }}</div>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="badge {{ \App\Support\UiHelper::statusBadgeClass($dest->status->value) }}">
                            {{ $dest->status->label() }}
                        </span>
                        @if($dest->status->canRetry())
                            <form method="POST" action="{{ route('publishing.destinations.retry', $dest) }}">
                                @csrf
                                <button type="submit" class="btn btn-primary btn-sm">Retry Destination</button>
                            </form>
                        @endif
                    </div>
                </div>

                @if($dest->platform_permalink)
                    <div class="text-xs">
                        <a href="{{ $dest->platform_permalink }}" target="_blank" rel="noopener noreferrer" class="text-volt-300 hover:underline">
                            View Published Post ({{ $dest->platform_post_id }})
                        </a>
                    </div>
                @endif

                @if($dest->last_error)
                    <div class="p-2.5 rounded bg-ink-900 border border-coral-500/30 text-xs text-coral-400">
                        {{ $dest->last_error_category ? "[{$dest->last_error_category}] " : '' }}{{ $dest->last_error }}
                    </div>
                @endif

                @if($dest->attempts->isNotEmpty())
                    <div class="border-t hairline pt-3 space-y-1.5">
                        <div class="eyebrow">Attempts</div>
                        @foreach($dest->attempts as $attempt)
                            <div class="text-xs text-ink-300 flex items-center justify-between">
                                <span>#{{ $attempt->attempt_number }} · {{ $attempt->status }} ({{ $attempt->duration_ms ?? 0 }}ms)</span>
                                <span class="text-ink-500">{{ $attempt->started_at->format('M d H:i:s') }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @endforeach
    </div>

    <div class="card card-pad h-fit space-y-3">
        <h3 class="text-sm font-semibold text-white">Approved Snapshot (v{{ $job->snapshot->version_number }})</h3>
        <p class="text-xs text-ink-400">Immutable snapshot bound to this publishing job.</p>
        <div class="p-3 rounded bg-ink-900 border hairline text-sm text-ink-100 whitespace-pre-line">
            {{ $job->snapshot->caption ?: '—' }}
        </div>
        <a href="{{ route('approvals.review', $job->approvalSubmission) }}" class="btn btn-outline btn-sm w-full">
            View Approval Record
        </a>
    </div>
</div>
@endsection
