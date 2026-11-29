# Social Platform Troubleshooting

- **Invalid OAuth state**: Ensure cookies/sessions are preserved across the OAuth redirect domain and `APP_URL` matches the callback host.
- **Account shows `Reconnect Required` or `Expired`**: Reconnect via `/social-accounts` to obtain a fresh token; scheduled jobs are preserved and will revalidate after reconnection.
- **Instagram rejects text-only post**: Instagram Graph API requires an image or video asset (`text_post` is unsupported).
- **Analytics shows `Unavailable` instead of `0`**: The platform does not expose that metric or permission is missing. MusicDesk intentionally displays `Unavailable` rather than fabricating zeros.
- **Webhook returns `403`**: Confirm `webhook_secret` in `/publishing/platform-settings` matches the platform's HMAC-SHA256 signing secret.
