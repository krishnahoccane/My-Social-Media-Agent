<?php

namespace App\Services\Analytics\Contracts;

use App\Enums\SocialPlatform;
use App\Models\SocialAccount;
use Carbon\Carbon;

interface SocialAnalyticsAdapterInterface
{
    public function platform(): SocialPlatform;

    /**
     * Fetch normalized account-level metrics & audience count for the given date window.
     * Unavailable metrics MUST be returned as null (never fabricated as 0).
     *
     * @return array{
     *   followers_count: ?int,
     *   daily_metrics: list<array{date: string, metric_key: string, value: ?float}>,
     *   demographics: ?array<string, mixed>,
     *   demographics_status: string,
     *   warnings: list<string>
     * }
     */
    public function fetchAccountAnalytics(SocialAccount $account, Carbon $start, Carbon $end): array;

    /**
     * Fetch normalized post-level metrics for a specific published post ID.
     * Unavailable metrics MUST be null.
     *
     * @return array{
     *   reach: ?int,
     *   impressions: ?int,
     *   views: ?int,
     *   likes: ?int,
     *   comments: ?int,
     *   shares: ?int,
     *   saves: ?int,
     *   clicks: ?int,
     *   video_views: ?int,
     *   watch_time_seconds: ?int,
     *   unavailable_metrics: list<string>
     * }
     */
    public function fetchPostAnalytics(SocialAccount $account, string $platformPostId): array;
}
