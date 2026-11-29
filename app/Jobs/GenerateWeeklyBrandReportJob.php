<?php

namespace App\Jobs;

use App\Enums\ResearchReportType;
use App\Models\Brand;
use App\Models\BrandCompetitor;
use App\Models\BrandTrend;
use App\Models\ResearchSchedule;
use App\Models\SeasonalOpportunity;
use App\Notifications\ResearchNotification;
use App\Services\Research\ResearchReportService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class GenerateWeeklyBrandReportJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [120, 600, 1200];

    public function __construct(
        public readonly int $brandId
    ) {}

    public function uniqueId(): string
    {
        return 'weekly-report-brand-' . $this->brandId . '-' . now()->format('Y-W');
    }

    public function handle(ResearchReportService $reportService): void
    {
        $brand = Brand::with('organization.owner')->find($this->brandId);
        if (! $brand || ! $brand->is_active) {
            return;
        }

        $schedule = ResearchSchedule::where('brand_id', $brand->id)->first();
        if ($schedule && $schedule->last_weekly_run_at && $schedule->last_weekly_run_at->isCurrentWeek()) {
            return;
        }

        $topTrends = BrandTrend::forBrand($brand)
            ->where('is_archived', false)
            ->where('created_at', '>=', now()->subDays(7))
            ->orderByDesc('opportunity_score')
            ->limit(5)
            ->get();

        $competitors = BrandCompetitor::forBrand($brand)
            ->where('monitoring_status', 'active')
            ->with('snapshots')
            ->get();

        $upcomingEvents = SeasonalOpportunity::forBrand($brand)
            ->where('starts_on', '>=', now()->toDateString())
            ->where('starts_on', '<=', now()->addDays(45)->toDateString())
            ->orderBy('starts_on')
            ->limit(5)
            ->get();

        $findings = $topTrends->map(fn ($t) => "[{$t->status->label()}] {$t->title} (Relevance {$t->relevance_score}%)")->all();
        foreach ($competitors as $comp) {
            $latest = $comp->snapshots->first();
            if ($latest) {
                $findings[] = "Competitor {$comp->name}: " . mb_substr($latest->executive_summary, 0, 180);
            }
        }

        $opportunities = $upcomingEvents->map(fn ($e) => "{$e->event_name} ({$e->starts_on->toDateString()}): {$e->marketing_opportunity}")->all();

        $report = $reportService->createReport(
            $brand,
            ResearchReportType::WeeklyIndustry,
            "{$brand->name} — Weekly Intelligence Report (" . now()->toDateString() . ')',
            [
                'executive_summary' => sprintf(
                    'Weekly summary for %s covering %d recent trend(s), %d monitored competitor(s), and %d upcoming seasonal opportunity(ies).',
                    $brand->name,
                    $topTrends->count(),
                    $competitors->count(),
                    $upcomingEvents->count()
                ),
                'key_findings' => $findings,
                'opportunities' => $opportunities,
                'sources' => [],
            ]
        );

        if ($brand->organization->googleDriveConnection?->isConnected()) {
            try {
                $reportService->syncToGoogleDrive($report);
            } catch (Throwable) {
                // Report remains saved in MySQL with drive_sync_status = failed.
            }
        }

        if ($schedule) {
            $schedule->update(['last_weekly_run_at' => now()]);
        }

        if ($schedule?->notify_on_weekly && $brand->organization->owner) {
            $brand->organization->owner->notify(new ResearchNotification(
                'weekly_report_generated',
                "Weekly Report Ready: {$brand->name}",
                "Your weekly intelligence report for {$brand->name} has been generated.",
                $brand->id,
                route('research.reports')
            ));
        }
    }
}
