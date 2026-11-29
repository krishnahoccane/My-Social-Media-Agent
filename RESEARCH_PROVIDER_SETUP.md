# Research Provider Setup Guide

## Environment Variables (`.env`)

```dotenv
RESEARCH_SEARCH_PROVIDER=gemini_grounded
RESEARCH_GROUNDED_SEARCH_ENABLED=true
RESEARCH_TIMEOUT_SECONDS=45
RESEARCH_MAX_SOURCES=10
```

## Gemini Grounded Search

1. Obtain a Gemini API key from Google AI Studio.
2. Set `GEMINI_API_KEY` in `.env` or configure it per organization in **AI & Research Settings** (`/ai/settings`).
3. Ensure `RESEARCH_GROUNDED_SEARCH_ENABLED=true`.
4. When `GEMINI_API_KEY` is not set or grounded search is disabled:
   - Live web research is disabled cleanly with a clear error message.
   - Stored trends, competitor reports, and research reports remain readable.
   - Super Administrators see a configuration warning on `/research`.

## Queue Worker & Scheduler

Ensure the database queue worker and Laravel Scheduler are running for automated daily/weekly research:

```bash
php artisan queue:work database --tries=3 --timeout=120
php artisan schedule:work
```
