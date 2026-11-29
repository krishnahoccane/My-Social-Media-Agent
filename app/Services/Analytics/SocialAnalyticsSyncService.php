<?php

namespace App\Services\Analytics;

use App\Enums\PublishingDestinationStatus;
use App\Models\SocialAccount;
use App\Models\SocialAnalyticsDailySnapshot;
use App\Models\SocialAnalyticsSync;
use App\Models\SocialAudienceSnapshot;
use App\Models\SocialPostAnalytics;
use App\Models\SocialPublishingDestination;
use App\Services\Publishing\SocialOAuthService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Throwable;

class SocialAnalyticsSyncService
{
    public function __construct(
        protected SocialAnalyticsManager $analyticsManager,
        protected SocialAnalyticsMetricRegistry $metricRegistry,
        protected SocialOAuthService $oAuthService
    ) {}

    public function syncAccount(
        SocialAccount $account,
        ?Carbon $start = null,
        ?Carbon $end = null,
        string $syncType = 'incremental'
    ): SocialAnalyticsSync {
        $tz = $account->brand?->timezone ?: 'UTC';
        $endDate = ($end ?? now($tz))->copy();
        $startDate = ($start ?? $endDate->copy()->subDays(7))->copy();

        $lock = Cache::lock("analytics_sync_acc_{$account->id}", 120);
        if (! $lock->get()) {
            return SocialAnalyticsSync::create([
                'organization_id' => $account->organization_id,
                'brand_id' => $account->brand_id,
                'social_account_id' => $account->id,
                'platform' => $account->platform->value,
                'sync_type' => $syncType,
                'status' => 'failed',
                'period_start' => $startDate->toDateString(),
                'period_end' => $endDate->toDateString(),
                'error_message' => 'Synchronization already in progress for this account.',
                'started_at' => now(),
                'completed_at' => now(),
            ]);
        }

        $sync = SocialAnalyticsSync::create([
            'organization_id' => $account->organization_id,
            'brand_id' => $account->brand_id,
            'social_account_id' => $account->id,
            'platform' => $account->platform->value,
            'sync_type' => $syncType,
            'status' => 'running',
            'period_start' => $startDate->toDateString(),
            'period_end' => $endDate->toDateString(),
            'started_at' => now(),
        ]);

        $records = 0;

        try {
            $account = $this->oAuthService->refreshIfNeeded($account);
            $adapter = $this->analyticsManager->adapter($account->platform);
            $accountData = $adapter->fetchAccountAnalytics($account, $startDate, $endDate);

            // Store daily metrics without overwriting valid historical values with null
            foreach ($accountData['daily_metrics'] as $point) {
                if ($point['value'] === null) {
                    continue;
                }

                SocialAnalyticsDailySnapshot::updateOrCreate(
                    [
                        'social_account_id' => $account->id,
                        'metric_date' => $point['date'],
                        'metric_key' => $point['metric_key'],
                    ],
                    [
                        'organization_id' => $account->organization_id,
                        'brand_id' => $account->brand_id,
                        'platform' => $account->platform->value,
                        'metric_value' => $point['value'],
                        'availability_status' => 'supported',
                        'retrieved_at' => now(),
                    ]
                );
                $records++;
            }

            // Store audience snapshot
            if ($accountData['followers_count'] !== null) {
                $prev = SocialAudienceSnapshot::where('social_account_id', $account->id)
                    ->where('snapshot_date', '<', $endDate->toDateString())
                    ->orderByDesc('snapshot_date')
                    ->first();

                $netChange = $prev && $prev->followers_count !== null
                    ? $accountData['followers_count'] - $prev->followers_count
                    : null;

                SocialAudienceSnapshot::updateOrCreate(
                    [
                        'social_account_id' => $account->id,
                        'snapshot_date' => $endDate->toDateString(),
                    ],
                    [
                        'organization_id' => $account->organization_id,
                        'brand_id' => $account->brand_id,
                        'platform' => $account->platform->value,
                        'followers_count' => $accountData['followers_count'],
                        'net_change' => $netChange,
                        'demographics_json' => $accountData['demographics'],
                        'demographics_status' => $accountData['demographics_status'],
                        'retrieved_at' => now(),
                    ]
                );
                $records++;
            }

            // Sync published posts for this account
            $destinations = SocialPublishingDestination::where('social_account_id', $account->id)
                ->where('status', PublishingDestinationStatus::Published->value)
                ->whereNotNull('platform_post_id')
                ->with('job.calendarEntry')
                ->latest('published_at')
                ->limit(50)
                ->get();

            foreach ($destinations as $dest) {
                $postMetrics = $adapter->fetchPostAnalytics($account, (string) $dest->platform_post_id);
                $engagements = $this->computeEngagements($postMetrics);
                $erReach = $this->metricRegistry->calculateEngagementRateByReach($engagements, $postMetrics['reach']);
                $erImpr = $this->metricRegistry->calculateEngagementRateByImpressions($engagements, $postMetrics['impressions']);

                SocialPostAnalytics::updateOrCreate(
                    [
                        'social_account_id' => $account->id,
                        'platform_post_id' => (string) $dest->platform_post_id,
                    ],
                    [
                        'organization_id' => $account->organization_id,
                        'brand_id' => $account->brand_id,
                        'social_publishing_destination_id' => $dest->id,
                        'content_calendar_entry_id' => $dest->job?->content_calendar_entry_id,
                        'platform' => $account->platform->value,
                        'campaign_name' => $dest->job?->calendarEntry?->campaign_name,
                        'published_at' => $dest->published_at,
                        'reach' => $postMetrics['reach'],
                        'impressions' => $postMetrics['impressions'],
                        'views' => $postMetrics['views'],
                        'engagements' => $engagements,
                        'likes' => $postMetrics['likes'],
                        'comments' => $postMetrics['comments'],
                        'shares' => $postMetrics['shares'],
                        'saves' => $postMetrics['saves'],
                        'clicks' => $postMetrics['clicks'],
                        'video_views' => $postMetrics['video_views'],
                        'watch_time_seconds' => $postMetrics['watch_time_seconds'],
                        'engagement_rate_by_reach' => $erReach,
                        'engagement_rate_by_impressions' => $erImpr,
                        'calculation_version' => 'v1',
                        'unavailable_metrics' => $postMetrics['unavailable_metrics'],
                        'retrieved_at' => now(),
                    ]
                );
                $records++;
            }

            $warnings = $accountData['warnings'] ?? [];
            $sync->update([
                'status' => empty($warnings) ? 'completed' : 'partial',
                'records_synced' => $records,
                'warnings_json' => $warnings ?: null,
                'completed_at' => now(),
            ]);
        } catch (Throwable $e) {
            $sync->update([
                'status' => 'failed',
                'records_synced' => $records,
                'error_message' => $e->getMessage(),
                'completed_at' => now(),
            ]);
        } finally {
            $lock->release();
        }

        return $sync->refresh();
    }

    /**
     * @param  array<string, mixed>  $metrics
     */
    protected function computeEngagements(array $metrics): ?int
    {
        $parts = array_filter([
            $metrics['likes'] ?? null,
            $metrics['comments'] ?? null,
            $metrics['shares'] ?? null,
            $metrics['saves'] ?? null,
        ], fn ($v) => $v !== null);

        return empty($parts) ? null : (int) array_sum($parts);
    }
}
