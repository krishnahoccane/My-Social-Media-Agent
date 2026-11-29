# Analytics Security

- **Tenant & Brand Isolation**: Every analytics table (`social_analytics_syncs`, `social_analytics_daily_snapshots`, `social_post_analytics`, `social_audience_snapshots`, `social_analytics_insights`, `social_analytics_reports`, `social_analytics_report_schedules`) is scoped by `organization_id` and `brand_id`.
- **Authorization**: `SocialAnalyticsReportPolicy` and `SocialAccountPolicy` protect report exports, print views, and manual sync triggers against IDOR.
- **Token Secrecy**: Access tokens are decrypted only inside backend sync jobs (`SyncSocialAccountAnalyticsJob`) and never serialized into report payloads or frontend views.
