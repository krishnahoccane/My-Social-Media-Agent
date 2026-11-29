# Platform Integration Guide & Capability Matrix

All adapters implement `App\Services\Publishing\Contracts\SocialPlatformAdapterInterface` and are registered in `SocialPlatformManager`.

| Platform | API Version | Supported Formats | Async Polling | Notes & App Review Requirements |
|---|---|---|---|---|
| **Facebook Pages** | Meta Graph `v21.0` | `text_post`, `single_image`, `carousel`, `reel`, `short_video` | No | Requires Meta App Review (`pages_manage_posts`, `pages_read_engagement`). |
| **Instagram Business** | Meta Graph `v21.0` | `single_image`, `carousel`, `reel`, `short_video` | Yes (`media_publish`) | Requires IG Business/Creator linked to FB Page + public HTTPS media URL. Text-only unsupported. |
| **LinkedIn** | REST API `202501` | `text_post`, `single_image` | No | Uses `/rest/posts`. Organization posting requires `w_organization_social` approval. |
| **X (Twitter)** | X API `v2` (PKCE) | `text_post` | No | Uses `/2/tweets`. Media upload requires v1.1 OAuth 1.0a or v2 media endpoint access. |
| **YouTube** | Data API `v3` | `reel`, `short_video` | Yes | Video-only; resumable upload requires verified Google OAuth quota. Text/image unsupported. |
| **TikTok** | Content Posting `v2` | `reel`, `short_video`, `carousel` | Yes (`/status/fetch/`) | Requires TikTok App Review for public Direct Post (`video.publish`). |

**Important:** Live platform publishing requires real developer app credentials, app review approval where applicable, and authorized test accounts. Automated tests in this repository verify adapters using mocked HTTP responses (`Http::fake`).
