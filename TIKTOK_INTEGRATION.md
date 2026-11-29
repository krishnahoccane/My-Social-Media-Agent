# TikTok Integration Guide

**Last Verified:** 2026-11-30  
**Official Docs:** https://developers.tiktok.com/doc/overview/  

## A. Overview
- **Supports**: TikTok OAuth 2.0 + refresh tokens, profile discovery (`/v2/user/info/`), Direct Post video init (`POST /v2/post/publish/video/init/` using `PULL_FROM_URL` signed HTTPS URL), async status polling (`POST /v2/post/publish/status/fetch/`), and Display API video metrics (`POST /v2/video/query/`).
- **Does Not Support**: Text-only or single static image posts; `reach`, `impressions`, `saves`, `clicks`.
- **API Version**: TikTok API `v2`.

## B. Developer Account Registration & C. Application Configuration
1. Register at https://developers.tiktok.com/ and create an app.
2. Add **Login Kit**, **Content Posting API**, and **Display API** products.
3. Configure Redirect URI: `https://your-domain/social-accounts/oauth/tiktok/callback`.
4. Verify your media-serving domain in TikTok Developer Portal (`PULL_FROM_URL` requires verified HTTPS domain).

## D. Permissions & Scopes
| Permission / Scope | Purpose | Required For | Approval / Review |
|---|---|---|---|
| `user.info.basic` | Read `open_id`, display name, avatar | Discovery | App Review |
| `user.info.stats` | Read `follower_count`, `likes_count`, `video_count` | Account Analytics | App Review |
| `video.publish` | Direct Post via Content Posting API | Publishing | App Review required for Public |
| `video.list` | Query video metrics via `/v2/video/query/` | Post Analytics | App Review |

## E. Credentials, F. OAuth, G. Publishing & H. Analytics
- Enter TikTok **Client Key** (`client_id`) and **Client Secret** (`client_secret`) in `/publishing/platform-settings` for **TikTok**.
- Publishing initiates `PULL_FROM_URL` and enters `awaiting_platform_processing`; `publishing:reconcile-status` polls `/v2/post/publish/status/fetch/` until `PUBLISH_COMPLETE`.

## I. Testing, J. Production & K. Troubleshooting
- Unapproved TikTok apps can only publish privately (`SELF_ONLY`) to Sandbox test users. Public Direct Post (`PUBLIC_TO_EVERYONE`) requires TikTok App Review.

## L. MusicDesk Implementation Reference
- Adapters: `TikTokAdapter`, `TikTokAnalyticsAdapter`
- Status: Implemented with mocked `Http::fake` tests; live posting & stats require TikTok App Review & verified HTTPS domain.
