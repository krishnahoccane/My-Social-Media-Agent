<?php

namespace App\Services\Analytics\Adapters;

use App\Enums\SocialPlatform;
use App\Models\SocialAccount;
use App\Services\Analytics\Contracts\SocialAnalyticsAdapterInterface;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;

class LinkedInAnalyticsAdapter implements SocialAnalyticsAdapterInterface
{
    public function platform(): SocialPlatform
    {
        return SocialPlatform::LinkedIn;
    }

    public function fetchAccountAnalytics(SocialAccount $account, Carbon $start, Carbon $end): array
    {
        $warnings = [];
        $daily = [];

        if (str_starts_with((string) $account->platform_account_id, 'urn:li:organization:')) {
            $res = Http::withToken($account->access_token)
                ->withHeaders(['LinkedIn-Version' => '202501'])
                ->get('https://api.linkedin.com/rest/organizationalEntityShareStatistics', [
                    'q' => 'organizationalEntity',
                    'organizationalEntity' => $account->platform_account_id,
                ]);

            if ($res->successful()) {
                $stats = $res->json('elements.0.totalShareStatistics') ?? [];
                if (isset($stats['impressionCount'])) {
                    $daily[] = [
                        'date' => $end->toDateString(),
                        'metric_key' => 'impressions',
                        'value' => (float) $stats['impressionCount'],
                    ];
                }
                if (isset($stats['clickCount'])) {
                    $daily[] = [
                        'date' => $end->toDateString(),
                        'metric_key' => 'clicks',
                        'value' => (float) $stats['clickCount'],
                    ];
                }
            } else {
                $warnings[] = 'LinkedIn organization share statistics unavailable: HTTP ' . $res->status();
            }
        } else {
            $warnings[] = 'LinkedIn member profile analytics are restricted; Organization Page URN required.';
        }

        return [
            'followers_count' => null,
            'daily_metrics' => $daily,
            'demographics' => null,
            'demographics_status' => 'unsupported_for_member_profiles',
            'warnings' => $warnings,
        ];
    }

    public function fetchPostAnalytics(SocialAccount $account, string $platformPostId): array
    {
        $res = Http::withToken($account->access_token)
            ->withHeaders(['LinkedIn-Version' => '202501'])
            ->get('https://api.linkedin.com/rest/organizationalEntityShareStatistics', [
                'q' => 'organizationalEntity',
                'organizationalEntity' => $account->platform_account_id,
                'shares[0]' => $platformPostId,
            ]);

        $stats = $res->successful() ? ($res->json('elements.0.totalShareStatistics') ?? []) : [];

        return [
            'reach' => null,
            'impressions' => isset($stats['impressionCount']) ? (int) $stats['impressionCount'] : null,
            'views' => null,
            'likes' => isset($stats['likeCount']) ? (int) $stats['likeCount'] : null,
            'comments' => isset($stats['commentCount']) ? (int) $stats['commentCount'] : null,
            'shares' => isset($stats['shareCount']) ? (int) $stats['shareCount'] : null,
            'saves' => null,
            'clicks' => isset($stats['clickCount']) ? (int) $stats['clickCount'] : null,
            'video_views' => null,
            'watch_time_seconds' => null,
            'unavailable_metrics' => ['reach', 'views', 'saves', 'video_views', 'watch_time_seconds'],
        ];
    }
}
