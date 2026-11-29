# Phase 8 — Social Media Analytics Architecture

Phase 8 implements a provider-independent **Social Media Analytics & Performance Intelligence** engine (`App\Services\Analytics\*`, `App\Livewire\Analytics\*`) inside the Laravel 13 monolith.

- **Metric Registry & Capability Matrix**: `SocialAnalyticsMetricRegistry` defines canonical metrics, formulas, versions, and per-platform availability (`supported`, `unsupported`, `requires_permission`).
- **Platform Adapters**: `FacebookAnalyticsAdapter`, `InstagramAnalyticsAdapter`, `LinkedInAnalyticsAdapter`, `XAnalyticsAdapter`, `YouTubeAnalyticsAdapter`, `TikTokAnalyticsAdapter` (managed by `SocialAnalyticsManager`).
- **Storage**: `social_analytics_syncs`, `social_analytics_daily_snapshots`, `social_post_analytics`, `social_audience_snapshots`, `social_analytics_insights`, `social_analytics_reports`, `social_analytics_report_schedules`.
- **No Live API Calls on Dashboard Load**: `SocialAnalyticsAggregationService` reads strictly from persisted database records; external APIs are called only inside queued `SyncSocialAccountAnalyticsJob` runs.
