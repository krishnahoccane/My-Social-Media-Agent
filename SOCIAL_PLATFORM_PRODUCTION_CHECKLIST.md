# Social Platform Production Checklist

- [ ] HTTPS enabled on production domain (`APP_URL=https://...`).
- [ ] All OAuth callback URIs registered (`/social-accounts/oauth/{platform}/callback`).
- [ ] Public Privacy Policy, Terms of Service, and Data Deletion URLs configured in platform developer portals.
- [ ] Meta Business Verification & App Review completed (`pages_manage_posts`, `pages_read_engagement`, `read_insights`, `instagram_basic`, `instagram_content_publish`, `instagram_manage_insights`).
- [ ] LinkedIn Community Management API approved for Organization Page posting & statistics.
- [ ] Google OAuth verification & YouTube Data API v3 quota approved.
- [ ] TikTok App Review & media domain verification completed.
- [ ] Laravel Scheduler (`php artisan schedule:run`) running every minute and database queue worker (`php artisan queue:work`) supervised.
