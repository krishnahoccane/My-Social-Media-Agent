# Social Account Connection & OAuth Guide

## 1. Super Admin Platform App Setup
1. Sign in as a **Super Admin** (`is_super_admin = true`).
2. Open **Administration -> Social Platform Apps** (`/publishing/platform-settings`).
3. Configure `client_id`, `client_secret`, `webhook_secret`, `api_version`, and enable the platform. All secrets are encrypted at rest via `SocialPlatformAppSetting`.

## 2. Connecting Brand Accounts
- Team members with `canManageSocialAccounts()` permissions connect accounts from `/social-accounts` via `/social-accounts/oauth/{platform}/redirect`.
- OAuth state and PKCE `code_verifier` are stored in the user's session and verified on callback (`/social-accounts/oauth/{platform}/callback`), along with brand ownership.
- Tokens are stored encrypted on `SocialAccount` (`access_token`, `refresh_token`) and never exposed to frontend HTML or JavaScript.

## 3. Account Health & Token Refresh
- `ConnectionStatus` tracks `connected`, `expiring_soon`, `expired`, `reconnect_required`, `permission_revoked`, `disconnected`, and `error`.
- `publishing:check-tokens` runs hourly to refresh expiring tokens via `SocialOAuthService::refreshIfNeeded()` and flag accounts needing reconnection without discarding scheduled jobs.
