# Publishing Security

- **Approval Gate**: Unapproved, expired, rejected, or withdrawn submissions cannot be scheduled or published. Approval is revalidated immediately before platform API calls.
- **Snapshot Immutability**: Publishing payloads are built from `ApprovalSubmissionSnapshot`; edits to live drafts never alter queued/scheduled payloads.
- **Tenant & Brand Isolation**: `SocialPublishingJobPolicy` and `SocialAccountPolicy` enforce organization membership, brand ownership, and `canManageSocialAccounts()`.
- **Token Secrecy**: `SocialAccount::$access_token`, `$refresh_token`, and `SocialPlatformAppSetting::$client_id`, `$client_secret`, `$webhook_secret` use Laravel `encrypted` casts and are `$hidden` from serialization.
- **Webhook Verification**: `SocialWebhookController` verifies HMAC-SHA256 signatures and deduplicates `(platform, event_id)` in `social_platform_webhook_events` to block replay attacks.
