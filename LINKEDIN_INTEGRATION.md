# LinkedIn Integration Guide

**Last Verified:** 2026-11-30  
**Official Docs:** https://learn.microsoft.com/en-us/linkedin/marketing/  

## A. Overview
- **Supports**: OAuth 2.0 + token refresh, member profile discovery (`/v2/userinfo`), text/image publishing (`/rest/posts` with `LinkedIn-Version: 202501`), and Organization Page share statistics (`/rest/organizationalEntityShareStatistics`).
- **Does Not Support**: Personal member profile post analytics (restricted by LinkedIn API); `reach`, `views`, `saves`.
- **API Version**: `202501`.

## B. Developer Account Registration
1. Visit https://www.linkedin.com/developers/ and click **Create App**.
2. Associate the app with a verified LinkedIn Company Page.
3. Under **Products**, request **Share on LinkedIn**, **Sign In with LinkedIn using OpenID Connect**, and (for organization pages/analytics) **Community Management API**.

## C. Application Configuration
- **Authorized Redirect URL**: `https://your-domain/social-accounts/oauth/linkedin/callback` (`social-accounts.oauth.callback`).

## D. Permissions & Scopes
| Permission / Scope | Purpose | Required For | Approval / Review |
|---|---|---|---|
| `openid`, `profile` | Retrieve `sub` and member name | Account discovery | Standard |
| `w_member_social` | Publish posts as authenticated member | Member Publishing | Standard |
| `w_organization_social` | Publish posts to Organization Pages | Org Publishing | Community Management API review |
| `r_organization_social` | Read `organizationalEntityShareStatistics` | Org Analytics | Community Management API review |

## E. Credentials
- Copy **Client ID** and **Client Secret** from the LinkedIn App **Auth** tab into `/publishing/platform-settings` for **LinkedIn**.

## F. OAuth Setup
- Initiate `/social-accounts/oauth/linkedin/redirect`; MusicDesk stores encrypted `access_token` and `refresh_token` and refreshes tokens automatically before expiry (`SocialOAuthService::refreshIfNeeded`).

## G. Publishing Configuration
- `POST https://api.linkedin.com/rest/posts` with `LinkedIn-Version: 202501` and `X-Restli-Protocol-Version: 2.0.0`, returning post URN in `x-restli-id`. Max commentary length: `3,000` characters.

## H. Analytics Configuration
- `GET https://api.linkedin.com/rest/organizationalEntityShareStatistics?q=organizationalEntity&organizationalEntity=urn:li:organization:{id}` (requires Organization Page URN and `r_organization_social`).

## I. Testing & J. Production Activation
- Test member posting with `Share on LinkedIn`; apply for **Community Management API** approval for organization-level publishing and analytics.

## K. Troubleshooting
- **403 / Insufficient Scope**: Ensure `Community Management API` is approved if using `urn:li:organization:*`.
- **Version Header Error**: Verify `api_version` is set to `202501` (or current active LinkedIn monthly version).

## L. MusicDesk Implementation Reference
- Adapters: `LinkedInAdapter`, `LinkedInAnalyticsAdapter`
- Status: Implemented with mocked `Http::fake` tests; organization analytics require Community Management API approval.
