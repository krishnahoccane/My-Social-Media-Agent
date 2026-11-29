<?php

namespace App\Services\Analytics;

use App\Enums\PublishingDestinationStatus;
use App\Models\Brand;
use App\Models\Organization;
use App\Models\SocialAnalyticsSync;
use App\Models\SocialAudienceSnapshot;
use App\Models\SocialPostAnalytics;
use App\Models\SocialPublishingDestination;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class SocialAnalyticsAggregationService
{
    /**
     * Build overview metrics strictly from persisted database records (no external API calls).
     *
     * @return array<string, mixed>
     */
    public function buildOverview(
        Organization $organization,
        ?Brand $brand,
        Carbon $start,
        Carbon $end,
        ?string $platform = null
    ): array {
        $destQuery = SocialPublishingDestination::where('organization_id', $organization->id)
            ->when($brand, fn ($q) => $q->where('brand_id', $brand->id))
            ->when($platform, fn ($q) => $q->where('platform', $platform))
            ->whereBetween('created_at', [$start->copy()->startOfDay(), $end->copy()->endOfDay()]);

        $totalDest = (clone $destQuery)->count();
        $publishedCount = (clone $destQuery)->where('status', PublishingDestinationStatus::Published->value)->count();
        $failedCount = (clone $destQuery)->where('status', PublishingDestinationStatus::Failed->value)->count();
        $successRate = $totalDest > 0 ? round(($publishedCount / $totalDest) * 100, 1) : null;

        $posts = SocialPostAnalytics::where('organization_id', $organization->id)
            ->when($brand, fn ($q) => $q->where('brand_id', $brand->id))
            ->when($platform, fn ($q) => $q->where('platform', $platform))
            ->where(function ($q) use ($start, $end): void {
                $q->whereBetween('published_at', [$start->copy()->startOfDay(), $end->copy()->endOfDay()])
                    ->orWhereNull('published_at');
            })
            ->get();

        // Only sum metrics where at least one post actually has a non-null value
        $sumOrNull = function (string $col) use ($posts): ?int {
            $vals = $posts->pluck($col)->filter(fn ($v) => $v !== null);

            return $vals->isEmpty() ? null : (int) $vals->sum();
        };

        $latestAudience = SocialAudienceSnapshot::where('organization_id', $organization->id)
            ->when($brand, fn ($q) => $q->where('brand_id', $brand->id))
            ->when($platform, fn ($q) => $q->where('platform', $platform))
            ->orderByDesc('snapshot_date')
            ->get()
            ->unique('social_account_id');

        $totalFollowers = $latestAudience->pluck('followers_count')->filter(fn ($v) => $v !== null);

        $lastSync = SocialAnalyticsSync::where('organization_id', $organization->id)
            ->when($brand, fn ($q) => $q->where('brand_id', $brand->id))
            ->whereIn('status', ['completed', 'partial'])
            ->latest('completed_at')
            ->first();

        return [
            'period_start' => $start->toDateString(),
            'period_end' => $end->toDateString(),
            'published_posts' => $publishedCount,
            'failed_posts' => $failedCount,
            'publishing_success_rate' => $successRate,
            'total_engagements' => $sumOrNull('engagements'),
            'total_reach' => $sumOrNull('reach'),
            'total_impressions' => $sumOrNull('impressions'),
            'total_views' => $sumOrNull('views'),
            'audience_size' => $totalFollowers->isEmpty() ? null : (int) $totalFollowers->sum(),
            'last_synced_at' => $lastSync?->completed_at,
            'platform_breakdown' => $this->platformBreakdown($posts),
            'campaign_breakdown' => $this->campaignBreakdown($posts),
        ];
    }

    /**
     * @param  Collection<int, SocialPostAnalytics>  $posts
     * @return list<array<string, mixed>>
     */
    protected function platformBreakdown(Collection $posts): array
    {
        return $posts->groupBy(fn (SocialPostAnalytics $p) => $p->platform->value)
            ->map(function (Collection $group, string $plat): array {
                $sumOrNull = fn (string $c) => $group->pluck($c)->filter(fn ($v) => $v !== null)->isEmpty()
                    ? null
                    : (int) $group->pluck($c)->filter(fn ($v) => $v !== null)->sum();

                return [
                    'platform' => $plat,
                    'posts' => $group->count(),
                    'engagements' => $sumOrNull('engagements'),
                    'reach' => $sumOrNull('reach'),
                    'impressions' => $sumOrNull('impressions'),
                    'views' => $sumOrNull('views'),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, SocialPostAnalytics>  $posts
     * @return list<array<string, mixed>>
     */
    protected function campaignBreakdown(Collection $posts): array
    {
        return $posts->filter(fn (SocialPostAnalytics $p) => ! empty($p->campaign_name))
            ->groupBy('campaign_name')
            ->map(function (Collection $group, string $campaign): array {
                return [
                    'campaign' => $campaign,
                    'posts' => $group->count(),
                    'engagements' => $group->pluck('engagements')->filter(fn ($v) => $v !== null)->sum(),
                ];
            })
            ->values()
            ->all();
    }
}
