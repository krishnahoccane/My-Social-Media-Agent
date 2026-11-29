<?php

namespace App\Services\Analytics;

class SocialAnalyticsMetricRegistry
{
    /**
     * Canonical metric definitions with explicit formulas & version.
     *
     * @return array<string, array{label: string, unit: string, formula: ?string, version: string}>
     */
    public function definitions(): array
    {
        return [
            'reach' => ['label' => 'Reach', 'unit' => 'unique_accounts', 'formula' => null, 'version' => 'v1'],
            'impressions' => ['label' => 'Impressions', 'unit' => 'views', 'formula' => null, 'version' => 'v1'],
            'views' => ['label' => 'Views', 'unit' => 'views', 'formula' => null, 'version' => 'v1'],
            'engagements' => ['label' => 'Engagements', 'unit' => 'interactions', 'formula' => 'likes + comments + shares + saves', 'version' => 'v1'],
            'likes' => ['label' => 'Likes / Reactions', 'unit' => 'count', 'formula' => null, 'version' => 'v1'],
            'comments' => ['label' => 'Comments / Replies', 'unit' => 'count', 'formula' => null, 'version' => 'v1'],
            'shares' => ['label' => 'Shares / Reposts', 'unit' => 'count', 'formula' => null, 'version' => 'v1'],
            'saves' => ['label' => 'Saves / Bookmarks', 'unit' => 'count', 'formula' => null, 'version' => 'v1'],
            'clicks' => ['label' => 'Clicks', 'unit' => 'count', 'formula' => null, 'version' => 'v1'],
            'watch_time_seconds' => ['label' => 'Watch Time', 'unit' => 'seconds', 'formula' => null, 'version' => 'v1'],
            'followers' => ['label' => 'Followers / Subscribers', 'unit' => 'accounts', 'formula' => null, 'version' => 'v1'],
            'engagement_rate_by_reach' => [
                'label' => 'Engagement Rate (by Reach)',
                'unit' => 'percent',
                'formula' => '(engagements / reach) * 100',
                'version' => 'v1',
            ],
            'engagement_rate_by_impressions' => [
                'label' => 'Engagement Rate (by Impressions)',
                'unit' => 'percent',
                'formula' => '(engagements / impressions) * 100',
                'version' => 'v1',
            ],
        ];
    }

    /**
     * Explicit per-platform analytics capability matrix.
     * Statuses: supported | unsupported | requires_permission | requires_account_type | requires_app_review
     *
     * @return array<string, array<string, mixed>>
     */
    public function capabilityMatrix(): array
    {
        return [
            'facebook' => [
                'api_version' => 'v21.0',
                'account_type' => 'Facebook Page',
                'required_permissions' => ['pages_show_list', 'pages_read_engagement', 'read_insights'],
                'metrics' => [
                    'reach' => 'supported',
                    'impressions' => 'supported',
                    'views' => 'unsupported',
                    'engagements' => 'supported',
                    'likes' => 'supported',
                    'comments' => 'supported',
                    'shares' => 'supported',
                    'saves' => 'unsupported',
                    'clicks' => 'supported',
                    'followers' => 'supported',
                    'watch_time_seconds' => 'requires_permission',
                ],
                'notes' => 'Requires Page Access Token and read_insights permission.',
            ],
            'instagram' => [
                'api_version' => 'v21.0',
                'account_type' => 'Instagram Business or Creator linked to Facebook Page',
                'required_permissions' => ['instagram_basic', 'instagram_manage_insights', 'pages_read_engagement'],
                'metrics' => [
                    'reach' => 'supported',
                    'impressions' => 'unsupported',
                    'views' => 'supported',
                    'engagements' => 'supported',
                    'likes' => 'supported',
                    'comments' => 'supported',
                    'shares' => 'supported',
                    'saves' => 'supported',
                    'clicks' => 'unsupported',
                    'followers' => 'supported',
                    'watch_time_seconds' => 'unsupported',
                ],
                'notes' => 'Meta v21.0 deprecated profile_views, website_clicks, and video_views; uses views, reach, likes, comments, shares, saved.',
            ],
            'linkedin' => [
                'api_version' => '202501',
                'account_type' => 'LinkedIn Organization Page (member profile analytics restricted)',
                'required_permissions' => ['r_organization_social'],
                'metrics' => [
                    'reach' => 'unsupported',
                    'impressions' => 'supported',
                    'views' => 'unsupported',
                    'engagements' => 'supported',
                    'likes' => 'supported',
                    'comments' => 'supported',
                    'shares' => 'supported',
                    'saves' => 'unsupported',
                    'clicks' => 'supported',
                    'followers' => 'requires_permission',
                    'watch_time_seconds' => 'unsupported',
                ],
                'notes' => 'Uses /rest/organizationalEntityShareStatistics. Personal profile analytics are not exposed.',
            ],
            'x' => [
                'api_version' => 'v2',
                'account_type' => 'X Account (Basic/Pro API tier required for non_public_metrics)',
                'required_permissions' => ['tweet.read', 'users.read'],
                'metrics' => [
                    'reach' => 'unsupported',
                    'impressions' => 'supported',
                    'views' => 'unsupported',
                    'engagements' => 'supported',
                    'likes' => 'supported',
                    'comments' => 'supported',
                    'shares' => 'supported',
                    'saves' => 'supported',
                    'clicks' => 'requires_permission',
                    'followers' => 'supported',
                    'watch_time_seconds' => 'unsupported',
                ],
                'notes' => 'Organic/non-public impression counts require owner-context OAuth 2.0 on eligible X API tiers.',
            ],
            'youtube' => [
                'api_version' => 'v3 / Analytics v2',
                'account_type' => 'YouTube Channel',
                'required_permissions' => ['youtube.readonly', 'yt-analytics.readonly'],
                'metrics' => [
                    'reach' => 'unsupported',
                    'impressions' => 'unsupported',
                    'views' => 'supported',
                    'engagements' => 'supported',
                    'likes' => 'supported',
                    'comments' => 'supported',
                    'shares' => 'supported',
                    'saves' => 'unsupported',
                    'clicks' => 'unsupported',
                    'followers' => 'supported',
                    'watch_time_seconds' => 'supported',
                ],
                'notes' => 'Data API v3 provides channel/video totals; YouTube Analytics API reports.query provides watch time & daily time-series.',
            ],
            'tiktok' => [
                'api_version' => 'v2',
                'account_type' => 'TikTok Account (Display API approved)',
                'required_permissions' => ['user.info.stats', 'video.list'],
                'metrics' => [
                    'reach' => 'unsupported',
                    'impressions' => 'unsupported',
                    'views' => 'supported',
                    'engagements' => 'supported',
                    'likes' => 'supported',
                    'comments' => 'supported',
                    'shares' => 'supported',
                    'saves' => 'unsupported',
                    'clicks' => 'unsupported',
                    'followers' => 'supported',
                    'watch_time_seconds' => 'unsupported',
                ],
                'notes' => 'Requires TikTok Display API & user.info.stats app review.',
            ],
        ];
    }

    public function calculateEngagementRateByReach(?int $engagements, ?int $reach): ?float
    {
        if ($engagements === null || $reach === null || $reach <= 0) {
            return null;
        }

        return round(($engagements / $reach) * 100, 4);
    }

    public function calculateEngagementRateByImpressions(?int $engagements, ?int $impressions): ?float
    {
        if ($engagements === null || $impressions === null || $impressions <= 0) {
            return null;
        }

        return round(($engagements / $impressions) * 100, 4);
    }
}
