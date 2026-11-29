# YouTube Integration Guide

**Last Verified:** 2026-11-30  
**Official Docs:** https://developers.google.com/youtube/v3  

## A. Overview
- **Supports**: Google OAuth 2.0 (`access_type=offline`, `prompt=consent`), channel discovery (`/youtube/v3/channels?mine=true`), channel subscriber/view statistics, and video statistics (`/youtube/v3/videos?part=statistics`).
- **Does Not Support**: Text-only posts, static image posts, `reach`, `impressions` (not exposed via Data API v3 `statistics`).
- **Publishing Limitation**: `YouTubeAdapter::publish()` validates video MIME types and explicitly throws a controlled exception noting that resumable binary video upload requires a prepared video stream and verified Google YouTube Data API v3 quota.

## B. Developer Account Registration & C. Application Configuration
1. Open https://console.cloud.google.com/, create/select a project, and enable **YouTube Data API v3** and **YouTube Analytics API**.
2. Configure **OAuth Consent Screen** and create **Web Application** OAuth 2.0 credentials.
3. Add Authorized Redirect URI: `https://your-domain/social-accounts/oauth/youtube/callback`.

## D. Permissions & Scopes
| Permission / Scope | Purpose | Required For | Approval / Review |
|---|---|---|---|
| `https://www.googleapis.com/auth/youtube.readonly` | Channel & video statistics | Discovery & Analytics | Google OAuth Verification |
| `https://www.googleapis.com/auth/youtube.upload` | Video upload | Publishing | Google OAuth Verification + Audit |
| `https://www.googleapis.com/auth/yt-analytics.readonly` | Watch time & daily reports | Extended Analytics | Google OAuth Verification |

## E. Credentials, F. OAuth & H. Analytics
- Enter Google **Client ID** and **Client Secret** in `/publishing/platform-settings` for **YouTube**.
- Analytics sync queries `/youtube/v3/channels?part=statistics&mine=true` and `/youtube/v3/videos?part=statistics&id={videoId}`.

## I. Testing, J. Production & K. Troubleshooting
- Unverified Google OAuth apps restrict uploaded videos to **Private** until Google API Services verification & quota audit are completed.

## L. MusicDesk Implementation Reference
- Adapters: `YouTubeAdapter`, `YouTubeAnalyticsAdapter`
- Status: OAuth, channel discovery, and Data API v3 analytics implemented & tested with `Http::fake`; resumable binary video upload requires live Google quota & stream preparation.
