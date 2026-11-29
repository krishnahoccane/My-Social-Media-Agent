<?php

namespace App\Services\Analytics\Adapters;

use App\Enums\SocialPlatform;
use App\Models\SocialAccount;
use App\Services\Analytics\Contracts\SocialAnalyticsAdapterInterface;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;

class TikTokAnalyticsAdapter implements SocialAnalyticsAdapterInterface
{
    public function platform(): SocialPlatform
    {
        return SocialPlatform::TikTok;
    }

    public function fetchAccountAnalytics(SocialAccount $account, Carbon $start, Carbon $end): array
    {
        $warnings = [];
        $res = Http::withToken($account->access_token)->get('https://open.tiktokapis.com/v2/user/info/', [
            'fields' => 'follower_count,likes_count,video_count',
        ]);

        $followers = null;
        if ($res->successful()) {
            $followers = $res->json('data.user.follower_count');
        } else {
            $warnings[] = 'TikTok user.info.stats lookup failed: HTTP ' . $res->status();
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
        $res = Http::withToken($account->access_token)
            ->post('https://open.tiktokapis.com/v2/video/query/?fields=id,like_count,comment_count,share_count,view_count', [
                'filters' => ['video_ids' => [$platformPostId]],
            ]);

        $video = $res->successful() ? ($res->json('data.videos.0') ?? []) : [];

        return [
            'reach' => null,
            'impressions' => null,
            'views' => isset($video['view_count']) ? (int) $video['view_count'] : null,
            'likes' => isset($video['like_count']) ? (int) $video['like_count'] : null,
            'comments' => isset($video['comment_count']) ? (int) $video['comment_count'] : null,
            'shares' => isset($video['share_count']) ? (int) $video['share_count'] : null,
            'saves' => null,
            'clicks' => null,
            'video_views' => isset($video['view_count']) ? (int) $video['view_count'] : null,
            'watch_time_seconds' => null,
            'unavailable_metrics' => ['reach', 'impressions', 'saves', 'clicks', 'watch_time_seconds'],
        ];
    }
}
