# Analytics Metric Dictionary

- **Engagements**: `likes + comments + shares + saves` (summed across available non-null fields).
- **Engagement Rate (by Reach)** (`v1`): `(engagements / reach) * 100` (computed only when `reach > 0`).
- **Engagement Rate (by Impressions)** (`v1`): `(engagements / impressions) * 100` (computed only when `impressions > 0`).
- **Unavailable vs Zero**: Metrics not exposed by a platform (e.g., `impressions` on Instagram v21.0, `reach` on LinkedIn/X/YouTube/TikTok) are stored as `null` and rendered as `Unavailable` / `N/A`, never fabricated as `0`.
