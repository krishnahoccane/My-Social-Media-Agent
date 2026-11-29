# Meta Facebook Pages Integration Guide

**Last Verified:** 2026-11-30  
**Official Docs:** https://developers.facebook.com/docs/pages-api/  

## A. Overview
- **Supports**: Page discovery (`/me/accounts`), text/link posts (`/{page-id}/feed`), photo posts (`/{page-id}/photos`), post ID & permalink retrieval, and Page/Post Insights (`/{page-id}/insights`, `/{post-id}/insights`).
- **Does Not Support**: Personal profile posting, Instagram Stories via Page endpoint, `saves` metric.
- **Supported Account Types**: Facebook Pages managed by an authenticated Page Admin/Editor.
- **API Version**: Meta Graph API `v21.0`.
- **Application Classes**: `App\Services\Publishing\Adapters\FacebookPagesAdapter`, `App\Services\Analytics\Adapters\FacebookAnalyticsAdapter`.

## B. Developer Account Registration
1. Visit https://developers.facebook.com/ and sign in with a verified Meta account.
2. Open **My Apps -> Create App** and select **Business** app type.
3. Add the **Facebook Login for Business** product.
4. Complete Meta **Business Verification** in Meta Business Suite before submitting for App Review.

## C. Application Configuration
- **App Domain**: Your production domain (e.g. `app.yourdomain.com`).
- **Privacy Policy URL / Terms URL**: Public HTTPS URLs required for Live Mode.
- **Valid OAuth Redirect URI**: `https://your-domain/social-accounts/oauth/facebook/callback` (route `social-accounts.oauth.callback`).
- **Webhook Callback**: `https://your-domain/webhooks/social/facebook` (route `webhooks.social`).

## D. Permissions & Scopes
| Permission / Scope | Purpose | Required For | Approval / Review |
|---|---|---|---|
| `pages_show_list` | List managed Facebook Pages | Account discovery | Standard / App Review |
| `pages_read_engagement` | Read Page engagement & metadata | Publishing & Analytics | App Review required for Live |
| `pages_manage_posts` | Publish posts & photos to Pages | Publishing | App Review required for Live |
| `read_insights` | Query `/{page-id}/insights` and `/{post-id}/insights` | Analytics | App Review required for Live |

## E. Credentials
- Obtain **App ID** (`client_id`) and **App Secret** (`client_secret`) from **App Settings -> Basic**.
- Enter them in MusicDesk under **Administration -> Social Platform Apps** (`/publishing/platform-settings`).
- Secrets are encrypted at rest in `social_platform_app_settings` and never exposed to frontend JavaScript.

## F. OAuth Setup
1. Configure `redirect_uri` in Meta App Settings.
2. In MusicDesk, open **Social Accounts** and initiate OAuth (`social-accounts.oauth.redirect`).
3. MusicDesk validates a 48-char random `state` in session, exchanges the code at `graph.facebook.com/v21.0/oauth/access_token`, fetches `/me/accounts`, and stores the encrypted Page Access Token on `SocialAccount`.

## G. Publishing Configuration
- **Text Post**: `POST /{page-id}/feed` (`message`).
- **Photo Post**: `POST /{page-id}/photos` (`url` via short-lived signed URL `publishing.media.serve`, `caption`).
- **Rate Limits**: Subject to Meta Graph API Page-level rate limits (`X-Page-Usage`).

## H. Analytics Configuration
- **Account**: `GET /{page-id}?fields=followers_count,fan_count` and `GET /{page-id}/insights?metric=page_impressions_unique,page_impressions,page_post_engagements&period=day`.
- **Post**: `GET /{post-id}/insights?metric=post_impressions_unique,post_impressions,post_clicks,post_reactions_like_total`.

## I. Testing
1. Add your Facebook account as a **Tester/Developer** in Meta App Roles while in Development Mode.
2. Connect the Page via `/social-accounts/oauth/facebook/redirect`.
3. Approve a test post in MusicDesk and publish; verify `platform_post_id` and `platform_permalink`.
4. Trigger **Sync Now** in Analytics (`/analytics`) and verify `reach` and `impressions` populate.

## J. Production Activation
- Complete **Business Verification**, submit screencasts for `pages_show_list`, `pages_read_engagement`, `pages_manage_posts`, and `read_insights` in **App Review**, and switch the app to **Live Mode**.

## K. Troubleshooting
- **Error #200 / Missing Permissions**: App is in Development Mode or lacks `pages_manage_posts` / `read_insights` Advanced Access.
- **Invalid Redirect URI**: Ensure `/social-accounts/oauth/facebook/callback` matches Meta's Valid OAuth Redirect URIs list exactly.

## L. MusicDesk Implementation Reference
- Adapters: `FacebookPagesAdapter`, `FacebookAnalyticsAdapter`
- Services: `SocialOAuthService`, `SocialPublishingService`, `SocialAnalyticsSyncService`
- Routes: `social-accounts.oauth.redirect`, `social-accounts.oauth.callback`, `webhooks.social`
- Status: Implemented with mocked `Http::fake` tests; live Meta publishing/insights require Meta App Review & live credentials.
