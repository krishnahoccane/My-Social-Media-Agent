# Publishing Scheduler & Retry Guide

## 1. Application-Managed Scheduling
- Scheduled timestamps are chosen in the **brand timezone** and persisted in UTC (`scheduled_at_utc`) alongside `timezone`.
- `routes/console.php` schedules:
  - `publishing:dispatch-due` (every minute): Claims due `scheduled` destinations and dispatches `PublishToSocialAccountJob`.
  - `publishing:check-tokens` (hourly): Refreshes expiring OAuth tokens and updates account health.
  - `publishing:reconcile-status` (every 5 minutes): Polls `awaiting_platform_processing` containers (e.g. Instagram, TikTok).

## 2. Idempotency, Retries & Duplicate Prevention
- `SocialPublishingExecutionService::executeDestination()` uses `DB::transaction()` + `lockForUpdate()` to atomically claim a destination, preventing duplicate concurrent execution.
- Failures are classified into `auth_failure`, `rate_limit`, `transient_outage`, `invalid_media`, `platform_error`, or `ambiguous_timeout`.
- Ambiguous timeouts mark the destination `Uncertain` (`manual_reconcile`) rather than blindly retrying to prevent duplicate posts.
- In multi-platform jobs with partial success (`PartiallyPublished`), `POST /publishing/destinations/{destination}/retry` retries **only** the failed destination.
