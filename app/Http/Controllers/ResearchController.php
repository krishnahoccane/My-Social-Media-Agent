<?php

namespace App\Http\Controllers;

use App\Enums\AiTaskStatus;
use App\Enums\TrendCategory;
use App\Models\BrandCompetitor;
use App\Models\BrandTrend;
use App\Models\ResearchReport;
use App\Models\ResearchSchedule;
use App\Models\ResearchTask;
use App\Models\SeasonalOpportunity;
use App\Services\Context\TenantContext;
use App\Services\Research\ResearchOrchestrator;
use App\Services\Research\ResearchReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Throwable;

class ResearchController extends Controller
{
    public function index(
        Request $request,
        TenantContext $tenantContext,
        ResearchOrchestrator $orchestrator
    ): View {
        $user = $request->user();
        $organization = $tenantContext->currentOrganization($user);
        $activeBrand = $tenantContext->currentBrand($user);

        $category = $request->string('category')->toString();
        $minRelevance = $request->integer('min_relevance', 0);

        $trends = $activeBrand
            ? BrandTrend::forBrand($activeBrand)
                ->where('is_archived', false)
                ->when($category !== '', fn ($q) => $q->where('category', $category))
                ->when($minRelevance > 0, fn ($q) => $q->where('relevance_score', '>=', $minRelevance))
                ->orderByDesc('opportunity_score')
                ->limit(6)
                ->get()
            : collect();

        $competitors = $activeBrand
            ? BrandCompetitor::forBrand($activeBrand)->with('snapshots')->limit(6)->get()
            : collect();

        $opportunities = $activeBrand
            ? SeasonalOpportunity::forBrand($activeBrand)
                ->where('starts_on', '>=', now()->toDateString())
                ->orderBy('starts_on')
                ->limit(5)
                ->get()
            : collect();

        $reports = $activeBrand
            ? ResearchReport::forBrand($activeBrand)->where('status', '!=', 'archived')->latest('id')->limit(5)->get()
            : collect();

        $tasks = $activeBrand
            ? ResearchTask::forBrand($activeBrand)->latest('id')->limit(6)->get()
            : collect();

        $lastCompletedTask = $activeBrand
            ? ResearchTask::forBrand($activeBrand)->where('status', AiTaskStatus::Completed->value)->latest('completed_at')->first()
            : null;

        $schedule = $activeBrand
            ? ResearchSchedule::where('brand_id', $activeBrand->id)->first()
            : null;

        return view('research.index', [
            'organization' => $organization,
            'activeBrand' => $activeBrand,
            'trends' => $trends,
            'competitors' => $competitors,
            'opportunities' => $opportunities,
            'reports' => $reports,
            'tasks' => $tasks,
            'lastCompletedTask' => $lastCompletedTask,
            'schedule' => $schedule,
            'categories' => TrendCategory::cases(),
            'liveAvailable' => $activeBrand ? $orchestrator->isLiveResearchAvailable($activeBrand) : false,
        ]);
    }

    public function saveSchedule(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        $activeBrand = $tenantContext->currentBrand($request->user());
        abort_if(! $activeBrand, 404);
        Gate::authorize('update', $activeBrand);

        $validated = $request->validate([
            'is_enabled' => ['nullable', 'boolean'],
            'daily_research_time' => ['required', 'string', 'max:8'],
            'weekly_report_day' => ['required', 'in:monday,tuesday,wednesday,thursday,friday,saturday,sunday'],
            'weekly_report_time' => ['required', 'string', 'max:8'],
            'geographic_scope' => ['nullable', 'string', 'max:120'],
            'notify_on_daily' => ['nullable', 'boolean'],
            'notify_on_weekly' => ['nullable', 'boolean'],
            'notify_on_failure' => ['nullable', 'boolean'],
        ]);

        ResearchSchedule::updateOrCreate(
            ['brand_id' => $activeBrand->id],
            [
                'organization_id' => $activeBrand->organization_id,
                'is_enabled' => $request->boolean('is_enabled'),
                'daily_research_time' => $validated['daily_research_time'],
                'weekly_report_day' => $validated['weekly_report_day'],
                'weekly_report_time' => $validated['weekly_report_time'],
                'geographic_scope' => $validated['geographic_scope'] ?: 'Global',
                'notify_on_daily' => $request->boolean('notify_on_daily'),
                'notify_on_weekly' => $request->boolean('notify_on_weekly'),
                'notify_on_failure' => $request->boolean('notify_on_failure'),
            ]
        );

        return back()->with('success', "Research schedule updated for {$activeBrand->name} ({$activeBrand->timezone}).");
    }

    public function trends(): View
    {
        return view('research.trends');
    }

    public function competitors(): View
    {
        return view('research.competitors');
    }

    public function industry(): View
    {
        return view('research.industry');
    }

    public function opportunities(): View
    {
        return view('research.opportunities');
    }

    public function reports(Request $request, TenantContext $tenantContext): View
    {
        $activeBrand = $tenantContext->currentBrand($request->user());
        $reportType = $request->string('report_type')->toString();
        $search = $request->string('search')->toString();

        $reports = $activeBrand
            ? ResearchReport::forBrand($activeBrand)
                ->when($reportType !== '', fn ($q) => $q->where('report_type', $reportType))
                ->when($search !== '', fn ($q) => $q->where('title', 'like', '%' . $search . '%'))
                ->latest('id')
                ->get()
            : collect();

        return view('research.reports', [
            'activeBrand' => $activeBrand,
            'reports' => $reports,
        ]);
    }

    public function showReport(Request $request, ResearchReport $report, TenantContext $tenantContext): View
    {
        $organization = $tenantContext->currentOrganization($request->user());
        abort_if(! $organization || $report->organization_id !== $organization->id, 403);
        Gate::authorize('view', $report->brand);

        $report->load(['brand', 'versions']);

        return view('research.report-show', [
            'report' => $report,
            'latestVersion' => $report->versions->first(),
        ]);
    }

    public function syncReportToDrive(
        Request $request,
        ResearchReport $report,
        TenantContext $tenantContext,
        ResearchReportService $reportService
    ): RedirectResponse {
        $organization = $tenantContext->currentOrganization($request->user());
        abort_if(! $organization || $report->organization_id !== $organization->id, 403);
        Gate::authorize('update', $report->brand);

        try {
            $reportService->syncToGoogleDrive($report, $request->user());

            return back()->with('success', 'Report synchronized to Google Drive.');
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function archiveReport(
        Request $request,
        ResearchReport $report,
        TenantContext $tenantContext,
        ResearchReportService $reportService
    ): RedirectResponse {
        $organization = $tenantContext->currentOrganization($request->user());
        abort_if(! $organization || $report->organization_id !== $organization->id, 403);
        Gate::authorize('update', $report->brand);

        $reportService->archive($report);

        return redirect()->route('research.reports')->with('success', 'Report archived.');
    }

    public function showTask(Request $request, ResearchTask $task, TenantContext $tenantContext): View
    {
        $organization = $tenantContext->currentOrganization($request->user());
        abort_if(! $organization || $task->organization_id !== $organization->id, 403);
        Gate::authorize('view', $task->brand);

        $task->load(['brand', 'sources', 'findings']);

        return view('research.task-show', [
            'task' => $task,
        ]);
    }
}
