<?php

namespace App\Services\Analytics\Adapters;

use App\Enums\SocialPlatform;
use App\Models\SocialAccount;
use App\Services\Analytics\Contracts\SocialAnalyticsAdapterInterface;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;

class XAnalyticsAdapter implements SocialAnalyticsAdapterInterface
{
    public function platform(): SocialPlatform
    {
        return SocialPlatform::X;
    }

    public function fetchAccountAnalytics(SocialAccount $account, Carbon $start, Carbon $end): array
    {
        $warnings = [];
        $res = Http::withToken($account->access_token)->get('https://api.twitter.com/2/users/me', [
            'user.fields' => 'public_metrics',
        ]);

        $followers = null;
        if ($res->successful()) {
            $followers = $res->json('data.public_metrics.followers_count');
        } else {
            $warnings[] = 'X account metrics lookup failed: HTTP ' . $res->status();
        }

        return [
            'followers_count' => $followers !== null ? (int) $followers : null,
            'daily_metrics' => [],
            'demographics' => null,
            'demographics_status' => 'unsupported',
            'warnings' => $warnings,
        ];
    }

    public function fetchPostAnalytics(SocialAccount $account, string $platformPostId): array
    {
        $res = Http::withToken($account->access_token)->get("https://api.twitter.com/2/tweets/{$platformPostId}", [
            'tweet.fields' => 'public_metrics,non_public_metrics,organic_metrics',
        ]);

        $pub = $res->successful() ? ($res->json('data.public_metrics') ?? []) : [];
        $org = $res->successful() ? ($res->json('data.organic_metrics') ?? []) : [];

        return [
            'reach' => null,
            'impressions' => $org['impression_count'] ?? $pub['impression_count'] ?? null,
            'views' => null,
            'likes' => $org['like_count'] ?? $pub['like_count'] ?? null,
            'comments' => $org['reply_count'] ?? $pub['reply_count'] ?? null,
            'shares' => $org['retweet_count'] ?? $pub['retweet_count'] ?? null,
            'saves' => $pub['bookmark_count'] ?? null,
            'clicks' => $org['url_link_clicks'] ?? null,
            'video_views' => null,
            'watch_time_seconds' => null,
            'unavailable_metrics' => ['reach', 'views', 'watch_time_seconds'],
        ];
    }
}
