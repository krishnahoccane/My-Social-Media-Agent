# Analytics Reporting & Security Guide

## Reporting (`ANALYTICS_REPORTING_GUIDE.md` & `ANALYTICS_SECURITY.md`)
- **Manual Reports**: `POST /analytics/reports` generates an immutable `SocialAnalyticsReport` payload snapshot.
- **Exports**: `GET /analytics/reports/{report}/csv` streams CSV; `GET /analytics/reports/{report}/print` opens a print/PDF-ready layout.
- **Scheduled Reports**: `analytics:send-reports` runs hourly and deduplicates per brand local calendar date (`last_sent_local_date`).
- **Security**: `SocialAnalyticsReportPolicy` enforces organization membership; all queries scope by `organization_id` and `brand_id`; tokens remain encrypted on `SocialAccount` and are never exposed in analytics views or exports.
