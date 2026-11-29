@extends('layouts.app')

@section('title', 'Overview')

@section('content')
@if (! empty($smtpWarning))
    <x-notice tone="amber" title="SMTP not configured:" class="mb-6">
        {{ $smtpWarning }}
    </x-notice>
@endif

<x-page-header
    :eyebrow="($organization?->name ?? 'Workspace') . ($activeBrand ? ' · ' . $activeBrand->name : '')"
    title="Marketing"
    accent="overview"
    :subtitle="$activeBrand ? ($activeBrand->industry ? $activeBrand->industry . ' · ' : '') . 'Brand intelligence, AI planning, and channel readiness' : 'Select or create a brand to unlock AI planning and research.'"
>
    <x-slot:actions>
        <a href="{{ route('ai.assistant') }}" class="btn btn-outline btn-sm">
            <x-icon name="sparkles" class="size-3.5 text-volt-300" /> AI Assistant
        </a>
        <a href="{{ route('research.index') }}" class="btn btn-outline btn-sm">
            <x-icon name="radar" class="size-3.5" /> Research
        </a>
        <a href="{{ route('content.calendar') }}" class="btn btn-primary btn-sm">
            <x-icon name="calendar" class="size-3.5" /> Content Calendar
        </a>
    </x-slot:actions>
</x-page-header>

{{-- Key Metrics --}}
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <x-stat
        label="Active brands"
        :value="$stats['active_brands']"
        icon="briefcase"
        :hint="$stats['total_brands'] . ' total in organization'"
    />
    <x-stat
        label="Discovered trends"
        :value="$stats['active_trends']"
        icon="trending-up"
        :hint="$activeBrand ? 'for ' . $activeBrand->name : 'select a brand'"
    />
    <x-stat
        label="Research reports"
        :value="$stats['research_reports']"
        icon="file-text"
        :hint="$activeBrand ? 'versioned reports' : 'select a brand'"
    />
    <x-stat
        label="Social accounts"
        :value="$stats['connected_social_accounts']"
        icon="share-2"
        :hint="$stats['total_social_accounts'] . ' configured for brand'"
    />
</div>

<div class="mt-6 grid gap-4 lg:grid-cols-2">
    {{-- Recent Trends --}}
    <div class="card overflow-hidden">
        <div class="flex items-center justify-between border-b hairline p-5 sm:p-6">
            <div>
                <h2 class="text-base font-semibold text-white">Recent trends</h2>
                <p class="mt-0.5 text-xs text-ink-400">Latest intelligence for {{ $activeBrand?->name ?? 'active brand' }}</p>
            </div>
            <a href="{{ route('research.trends') }}" class="btn btn-ghost btn-sm">Explore</a>
        </div>
        <div class="card-pad">
            @if ($recentTrends->isEmpty())
                <x-empty-state
                    icon="radar"
                    title="No trends discovered yet"
                    description="Run trend discovery in Research & Trends to surface source-backed opportunities."
                >
                    <x-slot:action>
                        <a href="{{ route('research.trends') }}" class="btn btn-primary btn-sm">Discover trends</a>
                    </x-slot:action>
                </x-empty-state>
            @else
                <div class="space-y-2.5">
                    @foreach ($recentTrends as $trend)
                        <div class="flex items-start justify-between gap-3 rounded-xl border border-white/[0.06] bg-ink-950/50 p-3.5">
                            <div>
                                <div class="text-sm font-medium text-white">{{ $trend->title }}</div>
                                <div class="mt-0.5 font-mono text-[11px] text-ink-400">
                                    {{ $trend->category->label() }} · {{ $trend->relevance_score }}% relevance
                                </div>
                            </div>
                            <span class="badge {{ \App\Support\UiHelper::statusBadgeClass($trend->status->value) }}">
                                {{ $trend->status->label() }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- Upcoming Opportunities --}}
    <div class="card overflow-hidden">
        <div class="flex items-center justify-between border-b hairline p-5 sm:p-6">
            <div>
                <h2 class="text-base font-semibold text-white">Upcoming opportunities</h2>
                <p class="mt-0.5 text-xs text-ink-400">Seasonal occasions & industry events</p>
            </div>
            <a href="{{ route('research.opportunities') }}" class="btn btn-ghost btn-sm">View all</a>
        </div>
        <div class="card-pad">
            @if ($upcomingOpportunities->isEmpty())
                <x-empty-state
                    icon="calendar-heart"
                    title="No upcoming opportunities"
                    description="Discover festivals, shopping seasons, and industry events tailored to this brand."
                >
                    <x-slot:action>
                        <a href="{{ route('research.opportunities') }}" class="btn btn-outline btn-sm">Find opportunities</a>
                    </x-slot:action>
                </x-empty-state>
            @else
                <div class="space-y-2.5">
                    @foreach ($upcomingOpportunities as $opp)
                        <div class="flex items-center justify-between gap-3 rounded-xl border border-white/[0.06] bg-ink-950/50 p-3.5">
                            <div>
                                <div class="text-sm font-medium text-white">{{ $opp->event_name }}</div>
                                <div class="mt-0.5 font-mono text-[11px] text-ink-400">
                                    {{ $opp->starts_on->format('M d, Y') }} · {{ $opp->country_or_region }}
                                </div>
                            </div>
                            <span class="badge badge-sky">{{ $opp->relevance_score }}% match</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>

{{-- Brands & Integrations --}}
<div class="mt-4 grid gap-4 lg:grid-cols-3">
    <div class="card overflow-hidden lg:col-span-2">
        <div class="flex items-center justify-between border-b hairline p-5 sm:p-6">
            <h2 class="text-base font-semibold text-white">Brands</h2>
            <a href="{{ route('brands.create') }}" class="btn btn-outline btn-sm">
                <x-icon name="plus" class="size-3.5" /> New brand
            </a>
        </div>
        @if ($brands->isEmpty())
            <div class="card-pad">
                <x-empty-state icon="briefcase" title="No brands created yet" description="Create your first brand to configure knowledge, guidelines, and content plans." />
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Brand</th>
                            <th>Industry</th>
                            <th>Timezone</th>
                            <th>Status</th>
                            <th class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($brands as $brand)
                            <tr>
                                <td class="font-medium text-white">
                                    <a href="{{ route('brands.show', $brand) }}" class="hover:text-volt-300">{{ $brand->name }}</a>
                                </td>
                                <td class="text-ink-400">{{ $brand->industry ?: '—' }}</td>
                                <td class="font-mono text-xs text-ink-400">{{ $brand->timezone }}</td>
                                <td>
                                    @if ($activeBrand?->id === $brand->id)
                                        <span class="badge badge-volt badge-dot">active</span>
                                    @else
                                        <span class="badge badge-ink">ready</span>
                                    @endif
                                </td>
                                <td class="text-right">
                                    @if ($activeBrand?->id !== $brand->id)
                                        <form method="POST" action="{{ route('brands.switch', $brand) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="btn btn-ghost btn-sm">Switch</button>
                                        </form>
                                    @endif
                                    <a href="{{ route('brands.show', $brand) }}" class="btn btn-ghost btn-sm">Open</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="card overflow-hidden">
        <div class="border-b hairline p-5 sm:p-6">
            <h2 class="text-base font-semibold text-white">Integrations</h2>
        </div>
        <div class="card-pad space-y-3">
            <div class="flex items-center justify-between rounded-xl border border-white/[0.06] bg-ink-950/50 p-3.5">
                <div>
                    <div class="text-sm font-medium text-white">Google Drive</div>
                    <div class="mt-0.5 text-xs text-ink-400">
                        {{ $driveConnection && $driveConnection->isConnected() ? $driveConnection->google_email : 'Not connected' }}
                    </div>
                </div>
                <span class="badge {{ $driveConnection ? \App\Support\UiHelper::statusBadgeClass($driveConnection->status->value) : 'badge-ink' }}">
                    {{ $driveConnection ? strtolower($driveConnection->status->label()) : 'disconnected' }}
                </span>
            </div>

            <div class="flex items-center justify-between rounded-xl border border-white/[0.06] bg-ink-950/50 p-3.5">
                <div>
                    <div class="text-sm font-medium text-white">Social channels</div>
                    <div class="mt-0.5 text-xs text-ink-400">{{ $stats['total_social_accounts'] }} configured</div>
                </div>
                <a href="{{ route('social-accounts.index') }}" class="btn btn-ghost btn-sm">Manage</a>
            </div>
        </div>
    </div>
</div>
@endsection
