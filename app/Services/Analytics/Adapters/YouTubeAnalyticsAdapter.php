<?php

namespace App\Services\Analytics\Adapters;

use App\Enums\SocialPlatform;
use App\Models\SocialAccount;
use App\Services\Analytics\Contracts\SocialAnalyticsAdapterInterface;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;

class YouTubeAnalyticsAdapter implements SocialAnalyticsAdapterInterface
{
    public function platform(): SocialPlatform
    {
        return SocialPlatform::YouTube;
    }

    public function fetchAccountAnalytics(SocialAccount $account, Carbon $start, Carbon $end): array
    {
        $warnings = [];
        $res = Http::withToken($account->access_token)->get('https://www.googleapis.com/youtube/v3/channels', [
            'part' => 'statistics',
            'mine' => 'true',
        ]);

        $stats = $res->successful() ? ($res->json('items.0.statistics') ?? []) : [];
        if (! $res->successful()) {
            $warnings[] = 'YouTube channel statistics unavailable: HTTP ' . $res->status();
        }

        $daily = [];
        if (isset($stats['viewCount'])) {
            $daily[] = [
                'date' => $end->toDateString(),
                'metric_key' => 'views',
                'value' => (float) $stats['viewCount'],
            ];
        }

        return [
            'followers_count' => isset($stats['subscriberCount']) ? (int) $stats['subscriberCount'] : null,
            'daily_metrics' => $daily,
            'demographics' => null,
            'demographics_status' => 'requires_yt_analytics_scope',
            'warnings' => $warnings,
        ];
    }

    public function fetchPostAnalytics(SocialAccount $account, string $platformPostId): array
    {
        $res = Http::withToken($account->access_token)->get('https://www.googleapis.com/youtube/v3/videos', [
            'part' => 'statistics',
            'id' => $platformPostId,
        ]);

        $stats = $res->successful() ? ($res->json('items.0.statistics') ?? []) : [];

        return [
            'reach' => null,
            'impressions' => null,
            'views' => isset($stats['viewCount']) ? (int) $stats['viewCount'] : null,
            'likes' => isset($stats['likeCount']) ? (int) $stats['likeCount'] : null,
            'comments' => isset($stats['commentCount']) ? (int) $stats['commentCount'] : null,
            'shares' => null,
            'saves' => null,
            'clicks' => null,
            'video_views' => isset($stats['viewCount']) ? (int) $stats['viewCount'] : null,
            'watch_time_seconds' => null,
            'unavailable_metrics' => ['reach', 'impressions', 'saves', 'clicks'],
        ];
    }
}
