<?php

namespace App\Services\Analytics;

use App\Models\Brand;
use App\Models\Organization;
use App\Models\SocialAnalyticsInsight;
use App\Models\SocialAnalyticsReport;
use App\Models\SocialPostAnalytics;
use App\Models\User;
use Carbon\Carbon;

class SocialAnalyticsReportService
{
    public function __construct(
        protected SocialAnalyticsAggregationService $aggregationService
    ) {}

    public function generateReport(
        Organization $organization,
        ?Brand $brand,
        Carbon $start,
        Carbon $end,
        string $reportType = 'custom',
        ?string $title = null,
        ?User $actor = null
    ): SocialAnalyticsReport {
        $overview = $this->aggregationService->buildOverview($organization, $brand, $start, $end);

        $topPosts = SocialPostAnalytics::where('organization_id', $organization->id)
            ->when($brand, fn ($q) => $q->where('brand_id', $brand->id))
            ->orderByDesc('engagements')
            ->limit(10)
            ->get()
            ->map(fn (SocialPostAnalytics $p) => [
                'platform' => $p->platform->value,
                'platform_post_id' => $p->platform_post_id,
                'campaign' => $p->campaign_name,
                'reach' => $p->reach,
                'impressions' => $p->impressions,
                'views' => $p->views,
                'engagements' => $p->engagements,
                'engagement_rate_by_reach' => $p->engagement_rate_by_reach,
                'engagement_rate_by_impressions' => $p->engagement_rate_by_impressions,
            ])
            ->all();

        $latestInsight = $brand
            ? SocialAnalyticsInsight::where('brand_id', $brand->id)->latest('id')->first()
            : null;

        $payload = [
            'overview' => $overview,
            'top_posts' => $topPosts,
            'ai_insight' => $latestInsight ? [
                'summary' => $latestInsight->summary_text,
                'recommendations' => $latestInsight->recommendations_json,
                'limitations' => $latestInsight->data_limitations_json,
            ] : null,
            'generated_at' => now()->toIso8601String(),
        ];

        return SocialAnalyticsReport::create([
            'organization_id' => $organization->id,
            'brand_id' => $brand?->id,
            'title' => $title ?: ($brand ? "{$brand->name} {$reportType} Analytics Report" : "{$organization->name} Analytics Report"),
            'report_type' => $reportType,
            'period_start' => $start->toDateString(),
            'period_end' => $end->toDateString(),
            'payload_json' => $payload,
            'created_by_user_id' => $actor?->id,
        ]);
    }

    public function toCsv(SocialAnalyticsReport $report): string
    {
        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ['Report', $report->title]);
        fputcsv($handle, ['Period', $report->period_start->toDateString() . ' to ' . $report->period_end->toDateString()]);
        fputcsv($handle, []);
        fputcsv($handle, ['Platform', 'Post ID', 'Campaign', 'Reach', 'Impressions', 'Views', 'Engagements', 'ER (Reach %)', 'ER (Impressions %)']);

        foreach ($report->payload_json['top_posts'] ?? [] as $row) {
            fputcsv($handle, [
                $row['platform'] ?? '',
                $row['platform_post_id'] ?? '',
                $row['campaign'] ?? '',
                $row['reach'] ?? 'N/A',
                $row['impressions'] ?? 'N/A',
                $row['views'] ?? 'N/A',
                $row['engagements'] ?? 'N/A',
                $row['engagement_rate_by_reach'] ?? 'N/A',
                $row['engagement_rate_by_impressions'] ?? 'N/A',
            ]);
        }

        rewind($handle);
        $csv = stream_get_contents($handle) ?: '';
        fclose($handle);

        return $csv;
    }
}
