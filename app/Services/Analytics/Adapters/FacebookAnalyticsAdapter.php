<?php

namespace App\Services\Analytics\Adapters;

use App\Enums\SocialPlatform;
use App\Models\SocialAccount;
use App\Services\Analytics\Contracts\SocialAnalyticsAdapterInterface;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;

class FacebookAnalyticsAdapter implements SocialAnalyticsAdapterInterface
{
    public function platform(): SocialPlatform
    {
        return SocialPlatform::Facebook;
    }

    public function fetchAccountAnalytics(SocialAccount $account, Carbon $start, Carbon $end): array
    {
        $pageId = $account->platform_account_id;
        $token = $account->access_token;
        $warnings = [];

        $pageRes = Http::get("https://graph.facebook.com/v21.0/{$pageId}", [
            'fields' => 'followers_count,fan_count',
            'access_token' => $token,
        ]);

        $followers = $pageRes->successful() ? ($pageRes->json('followers_count') ?? $pageRes->json('fan_count')) : null;
        if (! $pageRes->successful()) {
            $warnings[] = 'Page followers lookup failed: HTTP ' . $pageRes->status();
        }

        $insightsRes = Http::get("https://graph.facebook.com/v21.0/{$pageId}/insights", [
            'metric' => 'page_impressions_unique,page_impressions,page_post_engagements',
            'period' => 'day',
            'since' => $start->toDateString(),
            'until' => $end->toDateString(),
            'access_token' => $token,
        ]);

        $daily = [];
        if ($insightsRes->successful()) {
            $map = [
                'page_impressions_unique' => 'reach',
                'page_impressions' => 'impressions',
                'page_post_engagements' => 'engagements',
            ];
            foreach ($insightsRes->json('data', []) as $series) {
                $key = $map[$series['name'] ?? ''] ?? null;
                if (! $key) {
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
            $warnings[] = 'Page insights unavailable (HTTP ' . $insightsRes->status() . ').';
        }

        return [
            'followers_count' => $followers !== null ? (int) $followers : null,
            'daily_metrics' => $daily,
            'demographics' => null,
            'demographics_status' => 'requires_permission',
            'warnings' => $warnings,
        ];
    }

    public function fetchPostAnalytics(SocialAccount $account, string $platformPostId): array
    {
        $res = Http::get("https://graph.facebook.com/v21.0/{$platformPostId}/insights", [
            'metric' => 'post_impressions_unique,post_impressions,post_clicks,post_reactions_like_total',
            'access_token' => $account->access_token,
        ]);

        $metrics = [];
        if ($res->successful()) {
            foreach ($res->json('data', []) as $item) {
                $metrics[$item['name']] = $item['values'][0]['value'] ?? null;
            }
        }

        return [
            'reach' => isset($metrics['post_impressions_unique']) ? (int) $metrics['post_impressions_unique'] : null,
            'impressions' => isset($metrics['post_impressions']) ? (int) $metrics['post_impressions'] : null,
            'views' => null,
            'likes' => isset($metrics['post_reactions_like_total']) ? (int) $metrics['post_reactions_like_total'] : null,
            'comments' => null,
            'shares' => null,
            'saves' => null,
            'clicks' => isset($metrics['post_clicks']) ? (int) $metrics['post_clicks'] : null,
            'video_views' => null,
            'watch_time_seconds' => null,
            'unavailable_metrics' => ['views', 'saves', 'watch_time_seconds'],
        ];
    }
}
