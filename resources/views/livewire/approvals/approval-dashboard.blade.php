<div class="space-y-6">
    <x-page-header
        eyebrow="{{ $organization->name . ' · Phase 6' }}"
        title="Approvals & Collaboration"
        subtitle="Review immutable creative snapshots, track multi-stage sign-offs, and monitor three-batch approval deadlines."
    >
        <x-slot:actions>
            <a href="{{ route('approvals.workflows') }}" class="btn btn-outline btn-sm">Workflows</a>
            <a href="{{ route('approvals.settings') }}" class="btn btn-outline btn-sm">Reminder Settings</a>
        </x-slot:actions>
    </x-page-header>

    {{-- Scope Navigation Tabs --}}
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('approvals.index') }}" class="btn btn-sm {{ $scope === 'all' ? 'btn-primary' : 'btn-outline' }}">All</a>
        <a href="{{ route('approvals.pending') }}" class="btn btn-sm {{ $scope === 'pending' ? 'btn-primary' : 'btn-outline' }}">Pending Review</a>
        <a href="{{ route('approvals.submitted') }}" class="btn btn-sm {{ $scope === 'submitted' ? 'btn-primary' : 'btn-outline' }}">My Submissions</a>
        <a href="{{ route('approvals.history') }}" class="btn btn-sm {{ $scope === 'history' ? 'btn-primary' : 'btn-outline' }}">History</a>
    </div>

    {{-- Metrics Row --}}
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <div class="card card-pad">
            <div class="text-xs text-ink-400">Awaiting Review</div>
            <div class="text-2xl font-semibold text-white mt-1">{{ $metrics['awaiting_review'] }}</div>
        </div>
        <div class="card card-pad">
            <div class="text-xs text-ink-400">Awaiting Revisions</div>
            <div class="text-2xl font-semibold text-amber-glow mt-1">{{ $metrics['awaiting_revisions'] }}</div>
        </div>
        <div class="card card-pad">
            <div class="text-xs text-ink-400">Approved (Month)</div>
            <div class="text-2xl font-semibold text-mint-400 mt-1">{{ $metrics['approved_month'] }}</div>
        </div>
        <div class="card card-pad">
            <div class="text-xs text-ink-400">Rejected (Month)</div>
            <div class="text-2xl font-semibold text-coral-400 mt-1">{{ $metrics['rejected_month'] }}</div>
        </div>
        <div class="card card-pad">
            <div class="text-xs text-ink-400">Overdue</div>
            <div class="text-2xl font-semibold text-coral-400 mt-1">{{ $metrics['overdue'] }}</div>
        </div>
    </div>

    {{-- Batch Approval Overview --}}
    @if($batchSummaries->isNotEmpty())
        <div class="card card-pad space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-semibold text-white">Three-Batch Approval Windows</h2>
                <span class="text-xs text-ink-500">Completion = Approved / Total Entries</span>
            </div>
            <div class="grid gap-3 md:grid-cols-3">
                @foreach($batchSummaries as $item)
                    @php($b = $item['batch'])
                    @php($s = $item['summary'])
                    <div class="p-3 rounded-lg bg-ink-900 border hairline space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-semibold text-white">{{ $b->publishing_period_key }}</span>
                            @if($item['window'])
                                <span class="badge badge-volt">{{ str_replace('_', ' ', $item['window']) }}</span>
                            @else
                                <span class="badge badge-ink">outside window</span>
                            @endif
                        </div>
                        <div class="text-xs text-ink-400">
                            Initial: {{ $b->initial_approval_starts_at->format('M d') }}–{{ $b->initial_approval_ends_at->format('M d') }} ·
                            Final: {{ $b->finalization_starts_at->format('M d') }}–{{ $b->finalization_ends_at->format('M d') }}
                        </div>
                        <div class="flex flex-wrap gap-2 text-xs">
                            <span class="text-ink-300">{{ $s['approved_submissions'] }}/{{ $s['total_entries'] }} approved ({{ $s['completion_percentage'] }}%)</span>
                            @if($s['overdue_submissions'] > 0)
                                <span class="text-coral-400">{{ $s['overdue_submissions'] }} overdue</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Filters --}}
    <div class="flex flex-wrap items-center gap-3">
        <select wire:model.live="statusFilter" class="input py-1.5 text-xs w-48">
            <option value="">All Statuses</option>
            @foreach(\App\Enums\ApprovalStatus::cases() as $st)
                <option value="{{ $st->value }}">{{ $st->label() }}</option>
            @endforeach
        </select>

        <select wire:model.live="platformFilter" class="input py-1.5 text-xs w-44">
            <option value="">All Platforms</option>
            @foreach(\App\Enums\SocialPlatform::cases() as $pl)
                <option value="{{ $pl->value }}">{{ $pl->label() }}</option>
            @endforeach
        </select>
    </div>

    {{-- Submissions Table --}}
    @if($submissions->isEmpty())
        <div class="card card-pad text-center py-12 text-ink-400 text-sm">
            No approval submissions match the selected filters.
        </div>
    @else
        <div class="card overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b hairline text-xs text-ink-400 uppercase">
                    <tr>
                        <th class="px-4 py-3">Submission</th>
                        <th class="px-4 py-3">Brand / Platform</th>
                        <th class="px-4 py-3">Workflow Stage</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Submitted</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/[0.06]">
                    @foreach($submissions as $sub)
                        <tr class="hover:bg-white/[0.02]">
                            <td class="px-4 py-3">
                                <div class="font-medium text-white">{{ $sub->title }}</div>
                                <div class="text-xs text-ink-500">#{{ $sub->submission_number }} · {{ $sub->content_format->label() }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs text-ink-300">
                                {{ $sub->brand->name }} · {{ $sub->platform->label() }}
                            </td>
                            <td class="px-4 py-3 text-xs text-ink-300">
                                {{ $sub->workflow->name }} (Stage {{ $sub->current_stage_order }})
                            </td>
                            <td class="px-4 py-3">
                                <span class="badge {{ \App\Support\UiHelper::statusBadgeClass($sub->status->value) }}">
                                    {{ $sub->status->label() }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-xs text-ink-400">
                                {{ $sub->submitted_at?->diffForHumans() ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('approvals.review', $sub) }}" class="btn btn-outline btn-sm">Review</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
