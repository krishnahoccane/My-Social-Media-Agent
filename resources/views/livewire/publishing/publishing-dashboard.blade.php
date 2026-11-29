<div class="space-y-6">
    <x-page-header
        eyebrow="{{ $organization->name . ' · Phase 7' }}"
        title="Social Media Publishing"
        subtitle="Schedule and monitor approved multi-platform publications, destination statuses, and retry history."
    >
        <x-slot:actions>
            <a href="{{ route('publishing.calendar') }}" class="btn btn-outline btn-sm">Publishing Calendar</a>
            <a href="{{ route('social-accounts.index') }}" class="btn btn-outline btn-sm">Social Accounts</a>
        </x-slot:actions>
    </x-page-header>

    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('publishing.index') }}" class="btn btn-sm {{ $scope === 'all' ? 'btn-primary' : 'btn-outline' }}">All</a>
        <a href="{{ route('publishing.scheduled') }}" class="btn btn-sm {{ $scope === 'scheduled' ? 'btn-primary' : 'btn-outline' }}">Scheduled</a>
        <a href="{{ route('publishing.queue') }}" class="btn btn-sm {{ $scope === 'queue' ? 'btn-primary' : 'btn-outline' }}">Queue</a>
        <a href="{{ route('publishing.published') }}" class="btn btn-sm {{ $scope === 'published' ? 'btn-primary' : 'btn-outline' }}">Published</a>
        <a href="{{ route('publishing.failed') }}" class="btn btn-sm {{ $scope === 'failed' ? 'btn-primary' : 'btn-outline' }}">Failed</a>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <div class="card card-pad">
            <div class="text-xs text-ink-400">Scheduled</div>
            <div class="text-2xl font-semibold text-white mt-1">{{ $metrics['scheduled'] }}</div>
        </div>
        <div class="card card-pad">
            <div class="text-xs text-ink-400">Queued / Processing</div>
            <div class="text-2xl font-semibold text-amber-glow mt-1">{{ $metrics['queued'] }}</div>
        </div>
        <div class="card card-pad">
            <div class="text-xs text-ink-400">Published Today</div>
            <div class="text-2xl font-semibold text-mint-400 mt-1">{{ $metrics['published_today'] }}</div>
        </div>
        <div class="card card-pad">
            <div class="text-xs text-ink-400">Failed / Blocked</div>
            <div class="text-2xl font-semibold text-coral-400 mt-1">{{ $metrics['failed'] }}</div>
        </div>
        <div class="card card-pad">
            <div class="text-xs text-ink-400">Needs Reconnection</div>
            <div class="text-2xl font-semibold text-coral-400 mt-1">{{ $metrics['needs_reconnect'] }}</div>
        </div>
    </div>

    @if($jobs->isEmpty())
        <div class="card card-pad text-center py-12 text-ink-400 text-sm">
            No publishing jobs found. Approve a submission in Approvals to schedule or publish it.
        </div>
    @else
        <div class="card overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b hairline text-xs text-ink-400 uppercase">
                    <tr>
                        <th class="px-4 py-3">Content</th>
                        <th class="px-4 py-3">Destinations</th>
                        <th class="px-4 py-3">Scheduled</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Details</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/[0.06]">
                    @foreach($jobs as $job)
                        <tr class="hover:bg-white/[0.02]">
                            <td class="px-4 py-3">
                                <div class="font-medium text-white">{{ $job->approvalSubmission->title ?? 'Publishing Job #' . $job->id }}</div>
                                <div class="text-xs text-ink-500">{{ $job->brand->name }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach($job->destinations as $dest)
                                        <span class="badge {{ \App\Support\UiHelper::statusBadgeClass($dest->status->value) }}">
                                            {{ $dest->platform->label() }}: {{ $dest->status->label() }}
                                        </span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-4 py-3 text-xs text-ink-300">
                                {{ $job->scheduled_at_utc->copy()->setTimezone($job->timezone)->format('M d, Y H:i') }} ({{ $job->timezone }})
                            </td>
                            <td class="px-4 py-3">
                                <span class="badge {{ \App\Support\UiHelper::statusBadgeClass($job->status->value) }}">
                                    {{ $job->status->label() }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('publishing.show', $job) }}" class="btn btn-outline btn-sm">Inspect</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
