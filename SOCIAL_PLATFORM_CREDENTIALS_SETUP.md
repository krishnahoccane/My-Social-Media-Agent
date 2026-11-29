# Social Platform Credentials Setup

1. Sign in as a **Super Admin** (`is_super_admin = true`).
2. Navigate to **Administration -> Social Platform Apps** (`/publishing/platform-settings`).
3. For each platform you wish to enable:
   - Enter `client_id` (or App ID / Client Key).
   - Enter `client_secret` (or App Secret).
   - Optionally enter `webhook_secret` (HMAC-SHA256 verification secret).
   - Confirm `api_version`, `max_retries`, `max_media_size_mb`, and check **Enable**.
4. All credentials are stored encrypted at rest in `social_platform_app_settings` (`encrypted` cast, `$hidden` from serialization) and are never exposed to organization users or frontend JavaScript.
