# Meta Instagram Business Integration Guide

**Last Verified:** 2026-11-30  
**Official Docs:** https://developers.facebook.com/docs/instagram-platform/  

## A. Overview
- **Supports**: Single image, carousel, and Reel/video container publishing (`/{ig-user-id}/media` -> `/{ig-user-id}/media_publish`), async container status polling (`status_code`), and v21.0 Insights (`reach`, `views`, `likes`, `comments`, `shares`, `saved`, `followers_count`).
- **Does Not Support**: Text-only posts; personal Instagram accounts; deprecated v21.0 metrics (`profile_views`, `website_clicks`, `video_views`).
- **Supported Account Types**: Instagram Business or Creator account linked to a Facebook Page.
- **API Version**: Meta Graph API `v21.0`.

## B. Developer Account Registration
1. Register at https://developers.facebook.com/ and create a **Business** app.
2. Add **Facebook Login for Business** and **Instagram** products.
3. Link your Instagram Professional account to a Facebook Page you manage.

## C. Application Configuration
- **OAuth Redirect URI**: `https://your-domain/social-accounts/oauth/instagram/callback` (`social-accounts.oauth.callback`).
- **Webhook Callback**: `https://your-domain/webhooks/social/instagram`.

## D. Permissions & Scopes
| Permission / Scope | Purpose | Required For | Approval / Review |
|---|---|---|---|
| `instagram_basic` | Read IG Business profile & media | Discovery & Analytics | App Review required for Live |
| `instagram_content_publish` | Create containers & publish media | Publishing | App Review required for Live |
| `instagram_manage_insights` | Read IG account & media insights | Analytics | App Review required for Live |
| `pages_show_list` / `pages_read_engagement` | Resolve linked Facebook Page | Discovery | App Review required for Live |

## E. Credentials
- Enter Meta **App ID** (`client_id`) and **App Secret** (`client_secret`) under **Administration -> Social Platform Apps** (`/publishing/platform-settings`) for **Instagram**.

## F. OAuth Setup
1. Initiate `/social-accounts/oauth/instagram/redirect`.
2. MusicDesk exchanges the code, queries `/me/accounts?fields=instagram_business_account{id,username,name,profile_picture_url}`, and stores encrypted tokens on `SocialAccount`.

## G. Publishing Configuration
- **Two-Step Container Flow**:
  1. `POST /{ig-user-id}/media` with `image_url` (short-lived signed HTTPS URL from `publishing.media.serve`) and `caption` (max 2,200 chars).
  2. `POST /{ig-user-id}/media_publish` with `creation_id`.
  3. If container is still processing, destination enters `awaiting_platform_processing` and `publishing:reconcile-status` polls `GET /{creation-id}?fields=status_code` until `FINISHED`.

## H. Analytics Configuration
- **Account**: `GET /{ig-user-id}?fields=followers_count` and `GET /{ig-user-id}/insights?metric=reach,views&period=day`.
- **Media**: `GET /{ig-media-id}/insights?metric=reach,views,likes,comments,shares,saved`.
- **v21.0 Note**: `impressions` on media and `profile_views` / `website_clicks` / `video_views` are returned as `null` (`unavailable`) — never fabricated as `0`.

## I. Testing
- Test with an App Tester's Instagram Business account linked to a Facebook Page; verify container polling and insights sync.

## J. Production Activation
- Requires Meta Business Verification and App Review for `instagram_basic`, `instagram_content_publish`, and `instagram_manage_insights`, plus a publicly reachable HTTPS domain for media URLs.

## K. Troubleshooting
- **Container Timeout / Processing Error**: Ensure media URL is publicly reachable over HTTPS (`publishing.media.serve`) and meets IG aspect ratio/codec requirements.
- **No Linked IG Account**: Verify the Instagram account is switched to Business/Creator and linked in Facebook Page Settings.

## L. MusicDesk Implementation Reference
- Adapters: `InstagramBusinessAdapter`, `InstagramAnalyticsAdapter`
- Commands: `publishing:reconcile-status`, `analytics:sync`
- Status: Implemented with mocked `Http::fake` tests; live publishing/insights require Meta App Review & public HTTPS media URLs.
