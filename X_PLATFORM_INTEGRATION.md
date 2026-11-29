# X (Twitter) Platform Integration Guide

**Last Verified:** 2026-11-30  
**Official Docs:** https://developer.x.com/en/docs/x-api  

## A. Overview
- **Supports**: OAuth 2.0 PKCE (`S256`) + refresh tokens (`offline.access`), user lookup (`/2/users/me`), text publishing (`POST /2/tweets`, max 280 chars), and Tweet/User metrics (`public_metrics`, `non_public_metrics`, `organic_metrics`).
- **Does Not Support**: Direct v2 media upload in current adapter (requires v1.1 media endpoint or paid tier access); `reach`, `views`, `watch_time_seconds`.
- **API Version**: X API `v2`.

## B. Developer Account Registration
1. Register at https://developer.x.com/ and create a **Project & App**.
2. Note API tier limits: X Free tier has strict write caps; `non_public_metrics` / `organic_metrics` and higher read limits require Basic or Pro API tier.

## C. Application Configuration
- **App Type**: Web App (Confidential Client) with OAuth 2.0 enabled.
- **Callback URI**: `https://your-domain/social-accounts/oauth/x/callback` (`social-accounts.oauth.callback`).

## D. Permissions & Scopes
| Permission / Scope | Purpose | Required For | Approval / Review |
|---|---|---|---|
| `users.read` | Fetch `/2/users/me` & follower count | Discovery & Analytics | Standard |
| `tweet.read` | Read tweet metrics (`public_metrics`, `organic_metrics`) | Analytics | Tier-dependent |
| `tweet.write` | Publish tweets via `POST /2/tweets` | Publishing | Standard |
| `offline.access` | Issue `refresh_token` for background refresh | Token Refresh | Standard |

## E. Credentials & F. OAuth Setup
- Enter X **OAuth 2.0 Client ID** and **Client Secret** in `/publishing/platform-settings` for **X**.
- MusicDesk automatically generates a PKCE `code_verifier` and `S256` `code_challenge` during `/social-accounts/oauth/x/redirect`.

## G. Publishing & H. Analytics Configuration
- **Publish**: `POST https://api.twitter.com/2/tweets` (`text`).
- **Analytics**: `GET /2/users/me?user.fields=public_metrics` and `GET /2/tweets/{id}?tweet.fields=public_metrics,non_public_metrics,organic_metrics`.

## I. Testing, J. Production & K. Troubleshooting
- **429 Too Many Requests**: X enforces strict per-15-minute and monthly tweet/read quotas based on API tier.
- **401 / Token Expired**: Ensure `offline.access` is granted so `SocialOAuthService` can refresh the 2-hour access token.

## L. MusicDesk Implementation Reference
- Adapters: `XPlatformAdapter`, `XAnalyticsAdapter`
- Status: Implemented with mocked `Http::fake` tests; live usage requires X Developer Project credentials and eligible API tier.
