<?php

namespace App\Jobs;

use App\Enums\ResearchReportType;
use App\Enums\TrendCategory;
use App\Models\Brand;
use App\Models\ResearchSchedule;
use App\Notifications\ResearchNotification;
use App\Services\Research\ResearchReportService;
use App\Services\Research\SeasonalOpportunityService;
use App\Services\Research\TrendDiscoveryService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class RunDailyBrandResearchJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [60, 300, 900];

    public function __construct(
        public readonly int $brandId
    ) {}

    public function uniqueId(): string
    {
        return 'daily-research-brand-' . $this->brandId . '-' . now()->format('Y-m-d');
    }

    public function handle(
        TrendDiscoveryService $trendService,
        SeasonalOpportunityService $seasonalService,
        ResearchReportService $reportService
    ): void {
        $brand = Brand::with('organization.owner')->find($this->brandId);
        if (! $brand || ! $brand->is_active) {
            return;
        }

        $schedule = ResearchSchedule::where('brand_id', $brand->id)->first();
        if ($schedule && $schedule->last_daily_run_at && $schedule->last_daily_run_at->isToday()) {
            return;
        }

        try {
            $categories = $schedule?->research_categories ?: [TrendCategory::Industry->value];
            $firstCategory = TrendCategory::tryFrom((string) ($categories[0] ?? 'industry')) ?? TrendCategory::Industry;

            $trendResult = $trendService->discover($brand, $firstCategory);
            $region = $schedule?->geographic_scope ?: 'Global';
            $opportunities = $seasonalService->discover($brand, $region, 2);

            $findings = array_map(static fn ($t) => "{$t->title} (Relevance: {$t->relevance_score}%)", $trendResult['trends']);
            $oppSummaries = array_map(static fn ($o) => "{$o->event_name} ({$o->starts_on->toDateString()})", $opportunities);

            $reportService->createReport(
                $brand,
                ResearchReportType::DailyTrend,
                "{$brand->name} — Daily Trend Brief (" . now()->toDateString() . ')',
                [
                    'research_task_id' => $trendResult['task']->id,
                    'executive_summary' => $trendResult['task']->result_summary ?: 'Daily trend and seasonal scan completed.',
                    'key_findings' => $findings,
                    'opportunities' => $oppSummaries,
                    'sources' => [],
                ]
            );

            if ($schedule) {
                $schedule->update(['last_daily_run_at' => now()]);
            }

            if ($schedule?->notify_on_daily && $brand->organization->owner) {
                $brand->organization->owner->notify(new ResearchNotification(
                    'daily_research_completed',
                    "Daily Research Completed: {$brand->name}",
                    count($trendResult['trends']) . ' trend(s) and ' . count($opportunities) . ' seasonal opportunity(ies) recorded.',
                    $brand->id,
                    route('research.index')
                ));
            }
        } catch (Throwable $e) {
            if ($schedule?->notify_on_failure && $brand->organization->owner) {
                $brand->organization->owner->notify(new ResearchNotification(
                    'research_failed',
                    "Daily Research Failed: {$brand->name}",
                    $e->getMessage(),
                    $brand->id,
                    route('research.index')
                ));
            }

            throw $e;
        }
    }
}
