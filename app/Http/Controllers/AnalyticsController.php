<?php

namespace App\Http\Controllers;

use App\Jobs\SyncSocialAccountAnalyticsJob;
use App\Models\SocialAccount;
use App\Models\SocialAnalyticsReport;
use App\Services\Analytics\PerformanceInsightService;
use App\Services\Analytics\SocialAnalyticsMetricRegistry;
use App\Services\Analytics\SocialAnalyticsReportService;
use App\Services\Context\TenantContext;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Throwable;

class AnalyticsController extends Controller
{
    public function index(): View
    {
        return view('analytics.index', ['section' => 'overview']);
    }

    public function platforms(SocialAnalyticsMetricRegistry $registry): View
    {
        return view('analytics.index', ['section' => 'platforms']);
    }

    public function content(): View
    {
        return view('analytics.index', ['section' => 'content']);
    }

    public function campaigns(): View
    {
        return view('analytics.index', ['section' => 'campaigns']);
    }

    public function insights(): View
    {
        return view('analytics.index', ['section' => 'insights']);
    }

    public function reports(Request $request, TenantContext $tenantContext): View
    {
        $org = $tenantContext->currentOrganization($request->user());
        $brand = $tenantContext->currentBrand($request->user());
        abort_if(! $org, 404);

        $reports = SocialAnalyticsReport::forOrganization($org)
            ->when($brand, fn ($q) => $q->where('brand_id', $brand->id))
            ->latest('id')
            ->limit(30)
            ->get();

        return view('analytics.reports', [
            'organization' => $org,
            'brand' => $brand,
            'reports' => $reports,
        ]);
    }

    public function syncAccount(
        Request $request,
        SocialAccount $socialAccount
    ): RedirectResponse {
        Gate::authorize('view', $socialAccount);
        SyncSocialAccountAnalyticsJob::dispatch($socialAccount->id);

        return back()->with('toast', "Analytics sync queued for {$socialAccount->account_name}.");
    }

    public function generateInsights(
        Request $request,
        TenantContext $tenantContext,
        PerformanceInsightService $insightService
    ): RedirectResponse {
        $brand = $tenantContext->currentBrand($request->user());
        abort_if(! $brand, 404);
        Gate::authorize('update', $brand);

        try {
            $tz = $brand->timezone ?: 'UTC';
            $end = now($tz);
            $start = $end->copy()->subDays(30);
            $insightService->generateInsights($brand, $start, $end, $request->user(), 'monthly');

            return back()->with('toast', 'Advisory AI performance insights generated.');
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function createReport(
        Request $request,
        TenantContext $tenantContext,
        SocialAnalyticsReportService $reportService
    ): RedirectResponse {
        $org = $tenantContext->currentOrganization($request->user());
        $brand = $tenantContext->currentBrand($request->user());
        abort_if(! $org, 404);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'report_type' => ['required', 'in:weekly,monthly,campaign,platform,custom'],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
        ]);

        $reportService->generateReport(
            $org,
            $brand,
            Carbon::parse($validated['period_start']),
            Carbon::parse($validated['period_end']),
            $validated['report_type'],
            $validated['title'],
            $request->user()
        );

        return back()->with('toast', 'Analytics report generated.');
    }

    public function exportCsv(SocialAnalyticsReport $report, SocialAnalyticsReportService $reportService): Response
    {
        Gate::authorize('view', $report);
        $csv = $reportService->toCsv($report);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="analytics-report-' . $report->id . '.csv"',
        ]);
    }

    public function printReport(SocialAnalyticsReport $report): View
    {
        Gate::authorize('view', $report);

        return view('analytics.print-report', ['report' => $report]);
    }
}
