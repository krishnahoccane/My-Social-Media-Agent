# Analytics Synchronization Guide

- **Scheduled Sync**: `analytics:sync` runs daily at `02:00` via `routes/console.php`, dispatching `SyncSocialAccountAnalyticsJob` for active `Connected` / `ExpiringSoon` accounts.
- **Manual Sync**: Triggered per account via `POST /analytics/sync/{socialAccount}` (`analytics.sync-account`).
- **Concurrency & Preservation**: Uses `Cache::lock("analytics_sync_acc_{$id}", 120)` and `updateOrCreate` so partial API failures never overwrite valid historical data with nulls or zeros.
