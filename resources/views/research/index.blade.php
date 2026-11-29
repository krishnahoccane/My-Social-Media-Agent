@extends('layouts.app')

@section('title', 'Research & Trends')
@section('page_title', 'Research & Trends')

@section('content')
<x-ui.breadcrumbs :items="[['label' => 'Overview', 'url' => route('dashboard')], ['label' => 'Research & Trends']]" />

<x-ui.page-header
    title="Research & Trends Intelligence"
    :subtitle="$activeBrand ? 'Source-backed market intelligence for ' . $activeBrand->name . ' (' . $activeBrand->timezone . ')' : 'Select a brand to view its isolated research workspace.'"
    :badge="$liveAvailable ? 'Live Search Ready' : 'Provider Not Configured'"
>
    <x-slot:actions>
        <a href="{{ route('research.trends') }}" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1">
            <i data-lucide="trending-up"></i> Discover Trends
        </a>
        <a href="{{ route('research.competitors') }}" class="btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-1">
            <i data-lucide="swords"></i> Competitors
        </a>
        <a href="{{ route('research.industry') }}" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1">
            <i data-lucide="globe"></i> Industry Research
        </a>
    </x-slot:actions>
</x-ui.page-header>

@if (! $liveAvailable && auth()->user()->isSuperAdmin())
    <div class="alert alert-warning small d-flex align-items-center gap-2 mb-4">
        <i data-lucide="alert-triangle"></i>
        <span>Live web research is currently unavailable. Configure <code>GEMINI_API_KEY</code> in <code>.env</code> or <a href="{{ route('ai.settings') }}">AI & Research Settings</a>.</span>
    </div>
@endif

@if (! $activeBrand)
    <x-ui.empty-state
        icon="briefcase"
        title="No active brand selected"
        description="Create or select a brand to run isolated trend, competitor, industry, and seasonal research."
    >
        <x-slot:action>
            <a href="{{ route('brands.create') }}" class="btn btn-primary btn-sm">Create Brand</a>
        </x-slot:action>
    </x-ui.empty-state>
@else
    {{-- Filters & Freshness --}}
    <x-ui.card class="mb-4">
        <form method="GET" action="{{ route('research.index') }}" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-medium">Research Category</label>
                <select name="category" class="form-select form-select-sm">
                    <option value="">All Categories</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->value }}" @selected(request('category') === $cat->value)>{{ $cat->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-medium">Min Relevance (%)</label>
                <input type="number" min="0" max="100" name="min_relevance" value="{{ request('min_relevance', 0) }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-sm btn-primary w-100">Apply Filters</button>
            </div>
            <div class="col-md-3 text-md-end small text-body-secondary">
                Last update:
                <strong>{{ $lastCompletedTask?->completed_at?->diffForHumans() ?? 'No completed runs yet' }}</strong>
            </div>
        </form>
    </x-ui.card>

    <div class="row g-4">
        <div class="col-lg-7">
            <x-ui.card title="Trending Topics" subtitle="Ranked by evidence-based opportunity score" icon="trending-up" class="mb-4">
                <x-slot:actions>
                    <a href="{{ route('research.trends') }}" class="btn btn-sm btn-outline-secondary">Manage All</a>
                </x-slot:actions>
                @if ($trends->isEmpty())
                    <x-ui.empty-state icon="trending-up" title="No trends discovered yet" description="Use Trend Discovery to analyze current industry and content trends." />
                @else
                    <div class="d-flex flex-column gap-2">
                        @foreach ($trends as $trend)
                            <div class="glass-panel p-3">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                    <div class="fw-semibold">{{ $trend->title }}</div>
                                    <span class="badge {{ $trend->status->badgeClass() }}">{{ $trend->status->label() }}</span>
                                </div>
                                <p class="small text-body-secondary mb-2">{{ \Illuminate\Support\Str::limit($trend->description, 140) }}</p>
                                <div class="d-flex flex-wrap gap-2 small text-body-secondary">
                                    <span>Relevance: <strong>{{ $trend->relevance_score }}%</strong></span>
                                    <span>• Confidence: <strong>{{ $trend->confidence_score }}%</strong></span>
                                    <span>• Sources: <strong>{{ count($trend->source_references ?? []) }}</strong></span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-ui.card>

            <x-ui.card title="Recent Research Tasks" icon="activity">
                @if ($tasks->isEmpty())
                    <x-ui.empty-state icon="activity" title="No research tasks yet" description="Research executions and source logs will appear here." />
                @else
                    <x-ui.table :headers="['Task', 'Type', 'Sources', 'Status', '']">
                        @foreach ($tasks as $task)
                            <tr>
                                <td class="small fw-medium">{{ $task->title }}</td>
                                <td class="small text-body-secondary text-capitalize">{{ $task->task_type }}</td>
                                <td class="small">{{ $task->source_count }}</td>
                                <td><span class="badge {{ $task->status->badgeClass() }}">{{ $task->status->label() }}</span></td>
                                <td><a href="{{ route('research.tasks.show', $task) }}" class="btn btn-sm btn-outline-secondary">Details</a></td>
                            </tr>
                        @endforeach
                    </x-ui.table>
                @endif
            </x-ui.card>
        </div>

        <div class="col-lg-5 d-flex flex-column gap-4">
            <x-ui.card title="Competitor Overview" icon="swords">
                <x-slot:actions>
                    <a href="{{ route('research.competitors') }}" class="btn btn-sm btn-outline-secondary">Open</a>
                </x-slot:actions>
                @if ($competitors->isEmpty())
                    <x-ui.empty-state icon="swords" title="No competitors tracked" description="Add competitors to monitor public positioning and campaigns." />
                @else
                    <div class="d-flex flex-column gap-2">
                        @foreach ($competitors as $comp)
                            <div class="glass-panel p-2 px-3 d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-medium small">{{ $comp->name }}</div>
                                    <div class="text-body-secondary" style="font-size: 0.75rem;">{{ $comp->category->label() }}</div>
                                </div>
                                <span class="badge badge-glass-secondary small">{{ $comp->last_researched_at?->diffForHumans() ?? 'Pending' }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-ui.card>

            <x-ui.card title="Latest Research Reports" icon="file-text">
                <x-slot:actions>
                    <a href="{{ route('research.reports') }}" class="btn btn-sm btn-outline-secondary">Library</a>
                </x-slot:actions>
                @if ($reports->isEmpty())
                    <x-ui.empty-state icon="file-text" title="No reports yet" description="Generated industry, trend, and weekly reports appear here." />
                @else
                    <div class="d-flex flex-column gap-2">
                        @foreach ($reports as $rep)
                            <a href="{{ route('research.reports.show', $rep) }}" class="glass-panel p-2 px-3 text-decoration-none text-body d-flex justify-content-between align-items-center">
                                <span class="small fw-medium text-truncate">{{ $rep->title }}</span>
                                <span class="badge badge-glass-primary">v{{ $rep->current_version }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </x-ui.card>

            <x-ui.card title="Automated Research Schedule" subtitle="Timezone: {{ $activeBrand->timezone }}" icon="clock">
                <form method="POST" action="{{ route('research.schedule') }}" class="d-flex flex-column gap-2">
                    @csrf
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="schedEnabled" name="is_enabled" value="1" @checked($schedule?->is_enabled)>
                        <label class="form-check-label small fw-medium" for="schedEnabled">Enable Daily & Weekly Automation</label>
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label small">Daily Time</label>
                            <input type="time" name="daily_research_time" value="{{ $schedule?->daily_research_time ?? '06:00' }}" class="form-control form-control-sm">
                        </div>
                        <div class="col-6">
                            <label class="form-label small">Weekly Day</label>
                            <select name="weekly_report_day" class="form-select form-select-sm">
                                @foreach (['monday','tuesday','wednesday','thursday','friday','saturday','sunday'] as $day)
                                    <option value="{{ $day }}" @selected(($schedule?->weekly_report_day ?? 'monday') === $day)>{{ ucfirst($day) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small">Weekly Time</label>
                            <input type="time" name="weekly_report_time" value="{{ $schedule?->weekly_report_time ?? '08:00' }}" class="form-control form-control-sm">
                        </div>
                        <div class="col-6">
                            <label class="form-label small">Geographic Scope</label>
                            <input type="text" name="geographic_scope" value="{{ $schedule?->geographic_scope ?? 'Global' }}" class="form-control form-control-sm">
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-3 small mt-1">
                        <label class="form-check"><input type="checkbox" name="notify_on_weekly" value="1" class="form-check-input" @checked($schedule?->notify_on_weekly ?? true)> Weekly</label>
                        <label class="form-check"><input type="checkbox" name="notify_on_daily" value="1" class="form-check-input" @checked($schedule?->notify_on_daily)> Daily</label>
                        <label class="form-check"><input type="checkbox" name="notify_on_failure" value="1" class="form-check-input" @checked($schedule?->notify_on_failure ?? true)> Failures</label>
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary align-self-end mt-1">Save Schedule</button>
                </form>
            </x-ui.card>
        </div>
    </div>
@endif
@endsection
