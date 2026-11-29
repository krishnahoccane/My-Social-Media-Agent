# AI Performance Intelligence

`App\Services\Analytics\PerformanceInsightService` sends actual aggregated metrics from `SocialAnalyticsAggregationService` to Gemini via `AIRequestHandler` and `BrandContextService`.

- **Advisory Only**: `SocialAnalyticsInsight::$is_advisory_only` is always `true`.
- **Safeguards**: AI cannot modify historical metrics, approve content, or publish posts, and is instructed to flag small sample sizes and unavailable metrics without fabricating numbers.
