<div class="space-y-6">
    <x-page-header
        eyebrow="{{ $organization->name . ' · Publishing Schedule' }}"
        title="Publishing Calendar"
        subtitle="Each destination platform appears independently with its own schedule, status, and permalink."
    >
        <x-slot:actions>
            <a href="{{ route('publishing.index') }}" class="btn btn-outline btn-sm">Publishing Dashboard</a>
        </x-slot:actions>
    </x-page-header>

    @if($destinations->isEmpty())
        <div class="card card-pad text-center py-12 text-ink-400 text-sm">
            No scheduled or published destinations yet.
        </div>
    @else
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach($destinations as $dest)
                <a href="{{ route('publishing.show', $dest->social_publishing_job_id) }}" class="card card-pad space-y-2 hover:border-volt-400/40 transition-colors">
                    <div class="flex items-center justify-between gap-2">
                        <span class="badge badge-ink">{{ $dest->platform->label() }}</span>
                        <span class="badge {{ \App\Support\UiHelper::statusBadgeClass($dest->status->value) }}">
                            {{ $dest->status->label() }}
                        </span>
                    </div>
                    <h3 class="text-sm font-semibold text-white">{{ $dest->job->approvalSubmission->title ?? 'Post #' . $dest->id }}</h3>
                    <div class="text-xs text-ink-400">{{ $dest->socialAccount->account_name }} · {{ $dest->brand->name }}</div>
                    <div class="text-xs text-ink-500 pt-2 border-t hairline">
                        {{ $dest->scheduled_at_utc->copy()->setTimezone($dest->timezone)->format('M d, Y H:i') }} ({{ $dest->timezone }})
                    </div>
                </a>
            @endforeach
        </div>
    @endif
</div>
