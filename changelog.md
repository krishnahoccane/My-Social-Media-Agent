# Changelog — AI Social Media Manager

## v1.8.1 (2026-11-30)

### Shared Hosting / Redis & Packaging Fixes
- Added automatic runtime fallback from `redis` to `database` for session, cache, and queue drivers in `AppServiceProvider` when the PHP `redis` (`phpredis`) extension is not installed, resolving `Class "Redis" not found` on shared cPanel servers.
- Updated `InstallationService` and `RedisConnectionTester` so Redis is only enabled when `extension_loaded('redis')` is true.
- Moved release build artifacts to `/build/` (`build/v1.8.1.zip`) while preserving previous builds.

## v1.8.0 (2026-11-30)

### Shared cPanel / Root Deployment & Fresh Install Bootstrap
- Added root `.htaccess` to route `public_html` domain requests directly to `public/` while blocking direct web access to `.env`, `storage/`, `vendor/`, `app/`, `config/`, `database/`, and root config/documentation files.
- Added automatic `.env` + `APP_KEY` + `APP_URL` bootstrap in `public/index.php` and pre-install file-backed session/cache fallback in `AppServiceProvider` so `/install` loads cleanly on a fresh cPanel extraction.
- Enabled `trustProxies(at: '*')` in `bootstrap/app.php` for SSL reverse-proxy compatibility.
- Shortened all >64-character MySQL/MariaDB foreign key constraint names (`ccer_entry_id_fk`, `cscs_carousel_id_fk`, `csss_storyboard_id_fk`, `spa_dest_id_fk`, `spm_dest_id_fk`).

### Phase 8 — Social Media Analytics & Performance Intelligence
- Added cross-platform analytics schema (`social_analytics_syncs`, `social_analytics_daily_snapshots`, `social_post_analytics`, `social_audience_snapshots`, `social_analytics_insights`, `social_analytics_reports`, `social_analytics_report_schedules`).
- Added `SocialAnalyticsMetricRegistry` with explicit formulas (`engagement_rate_by_reach`, `engagement_rate_by_impressions`) and per-platform capability matrix (`supported`, `unsupported`, `requires_permission`).
- Added analytics adapters for Facebook Pages (`v21.0`), Instagram Business (`v21.0`), LinkedIn (`202501`), X (`v2`), YouTube (`v3`), and TikTok (`v2`). Unsupported metrics remain `null` (`Unavailable`) rather than fabricated zeros.
- Added queued analytics sync (`SyncSocialAccountAnalyticsJob`, `analytics:sync`), dashboard aggregation (`SocialAnalyticsAggregationService`), advisory AI insights (`PerformanceInsightService`), scheduled reports (`analytics:send-reports`), CSV export, and print/PDF report view.
- Audited and documented all 6 social platform integration guides (`META_FACEBOOK_PAGES_INTEGRATION.md`, `META_INSTAGRAM_BUSINESS_INTEGRATION.md`, `LINKEDIN_INTEGRATION.md`, `X_PLATFORM_INTEGRATION.md`, `YOUTUBE_INTEGRATION.md`, `TIKTOK_INTEGRATION.md`) plus capability matrix, credentials setup, production checklist, and troubleshooting guides.

### Phase 7 — Social Media Publishing & Scheduling Engine
- Added `SocialPlatformAppSetting` (encrypted OAuth client credentials & webhook secrets), `SocialPublishingJob`, `SocialPublishingDestination`, `SocialPublishingAttempt` (immutable), `SocialPublishingMedia`, and `SocialPlatformWebhookEvent`.
- Added `SocialOAuthService`, `SocialPlatformManager`, and adapters for Facebook Pages, Instagram Business, LinkedIn, X, YouTube, and TikTok.
- Enforced `ApprovalStatus::Approved` and immutable `ApprovalSubmissionSnapshot` before scheduling or publishing, with atomic `lockForUpdate()` execution, multi-platform partial success, failed-destination-only retry, and HMAC-SHA256 webhook verification.
- Added scheduled commands `publishing:dispatch-due`, `publishing:check-tokens`, and `publishing:reconcile-status`, plus `PublishingDashboard` and `PublishingCalendar`.

### Phase 6 — Approvals & Collaboration
- Added configurable multi-stage approval workflows (`sequential` / `parallel`, `all` / `any_one`), immutable `ApprovalSubmissionSnapshot`, immutable `ApprovalDecision`, and `ApprovalActivityLog`.
- Added threaded internal vs. `client_visible` comments, `@mentions`, resolution toggles, normalized-coordinate visual annotations, and external white-labeled `ClientReviewPortal` with SHA-256 hashed tokens and rate limiting.
- Integrated three-batch approval windows (`BatchScheduleService`), deduplicated brand-timezone reminders (`approvals:send-reminders`, `approvals:check-deadlines`, `approvals:expire-invitations`), and advisory AI review.

### Phase 5 — AI Content Studio
- Added `ContentStudioProject`, multi-version copywriting & transformations, versioned creative briefs, capability-checked AI image generation (`ImageGenerationManager`), Google Drive archival (`ArchiveStudioAssetToDriveJob`), Carousel Studio, Reels & Storyboard planner, and 6 Studio AI tools.

### Phases 1–4 — Foundation, AI Marketing Manager, Research & Content Calendar
- Multi-organization & multi-brand SaaS foundation with 5-step Installation Wizard, Google Drive API v3 integration, MusicDesk Dark-Only Tailwind CSS v4 + Alpine.js design system, White-Label theming, Gemini AI Marketing Manager with persistent brand memory, Research & Trends Intelligence Engine, and Three-Batch Content Strategy & Calendar Engine.
