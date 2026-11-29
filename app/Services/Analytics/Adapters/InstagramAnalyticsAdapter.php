<?php

namespace App\Services\Analytics\Adapters;

use App\Enums\SocialPlatform;
use App\Models\SocialAccount;
use App\Services\Analytics\Contracts\SocialAnalyticsAdapterInterface;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;

class InstagramAnalyticsAdapter implements SocialAnalyticsAdapterInterface
{
    public function platform(): SocialPlatform
    {
        return SocialPlatform::Instagram;
    }

    public function fetchAccountAnalytics(SocialAccount $account, Carbon $start, Carbon $end): array
    {
        $igId = $account->platform_account_id;
        $token = $account->access_token;
        $warnings = [];

        $profileRes = Http::get("https://graph.facebook.com/v21.0/{$igId}", [
            'fields' => 'followers_count',
            'access_token' => $token,
        ]);
        $followers = $profileRes->successful() ? $profileRes->json('followers_count') : null;

        // Meta Graph API v21.0: profile_views & website_clicks deprecated; use reach & views
        $insightsRes = Http::get("https://graph.facebook.com/v21.0/{$igId}/insights", [
            'metric' => 'reach,views',
            'period' => 'day',
            'since' => $start->timestamp,
            'until' => $end->timestamp,
            'access_token' => $token,
        ]);

        $daily = [];
        if ($insightsRes->successful()) {
            foreach ($insightsRes->json('data', []) as $series) {
                $key = $series['name'] ?? null;
                if (! in_array($key, ['reach', 'views'], true)) {
                    continue;
                }
                foreach ($series['values'] ?? [] as $point) {
                    $daily[] = [
                        'date' => Carbon::parse($point['end_time'])->toDateString(),
                        'metric_key' => $key,
                        'value' => isset($point['value']) && is_numeric($point['value']) ? (float) $point['value'] : null,
                    ];
                }
            }
        } else {
            $warnings[] = 'Instagram account insights unavailable: HTTP ' . $insightsRes->status();
        }

        return [
            'followers_count' => $followers !== null ? (int) $followers : null,
            'daily_metrics' => $daily,
            'demographics' => null,
            'demographics_status' => 'requires_minimum_audience_100',
            'warnings' => $warnings,
        ];
    }

    public function fetchPostAnalytics(SocialAccount $account, string $platformPostId): array
    {
        // v21.0 uses reach, views, likes, comments, shares, saved (video_views deprecated)
        $res = Http::get("https://graph.facebook.com/v21.0/{$platformPostId}/insights", [
            'metric' => 'reach,views,likes,comments,shares,saved',
            'access_token' => $account->access_token,
        ]);

        $metrics = [];
        if ($res->successful()) {
            foreach ($res->json('data', []) as $item) {
                $metrics[$item['name']] = $item['values'][0]['value'] ?? null;
            }
        }

        return [
            'reach' => isset($metrics['reach']) ? (int) $metrics['reach'] : null,
            'impressions' => null,
            'views' => isset($metrics['views']) ? (int) $metrics['views'] : null,
            'likes' => isset($metrics['likes']) ? (int) $metrics['likes'] : null,
            'comments' => isset($metrics['comments']) ? (int) $metrics['comments'] : null,
            'shares' => isset($metrics['shares']) ? (int) $metrics['shares'] : null,
            'saves' => isset($metrics['saved']) ? (int) $metrics['saved'] : null,
            'clicks' => null,
            'video_views' => null,
            'watch_time_seconds' => null,
            'unavailable_metrics' => ['impressions', 'clicks', 'video_views', 'watch_time_seconds'],
        ];
    }
}
