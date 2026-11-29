# AI Social Media Manager

A modular **Laravel 13** SaaS platform for managing multiple organizations, isolated brands, brand knowledge bases, Google Drive media storage, social media accounts, and AI-assisted marketing workflows.

## Technology Stack

- **Backend**: Laravel 13, PHP 8.3+
- **Database**: MySQL 8 (SQLite supported for local/in-memory testing)
- **Frontend**: Blade, Livewire 4, Bootstrap 5, Vite, Lucide Icons
- **Queue & Cache**: Laravel Database Queue & Database Cache
- **Storage Integration**: Google Drive API v3 (`google/apiclient`)
- **AI & Media**: Google Gemini API (Text + Imagen), Google Drive API v3

## Phase Documentation
- Phase 5 AI Content Studio: [`CONTENT_STUDIO_ARCHITECTURE.md`](CONTENT_STUDIO_ARCHITECTURE.md), [`CONTENT_STUDIO_USER_GUIDE.md`](CONTENT_STUDIO_USER_GUIDE.md), [`IMAGE_GENERATION_SETUP.md`](IMAGE_GENERATION_SETUP.md), [`CONTENT_STUDIO_SECURITY.md`](CONTENT_STUDIO_SECURITY.md), [`PHASE_5_COMPLETION.md`](PHASE_5_COMPLETION.md)
- Phase 6 Approvals & Collaboration: [`APPROVAL_ARCHITECTURE.md`](APPROVAL_ARCHITECTURE.md), [`APPROVAL_WORKFLOW_GUIDE.md`](APPROVAL_WORKFLOW_GUIDE.md), [`CLIENT_REVIEW_PORTAL.md`](CLIENT_REVIEW_PORTAL.md), [`APPROVAL_SECURITY.md`](APPROVAL_SECURITY.md), [`APPROVAL_NOTIFICATION_SETUP.md`](APPROVAL_NOTIFICATION_SETUP.md), [`PHASE_6_COMPLETION.md`](PHASE_6_COMPLETION.md)
- Phase 7 Social Media Publishing: [`SOCIAL_PUBLISHING_ARCHITECTURE.md`](SOCIAL_PUBLISHING_ARCHITECTURE.md), [`SOCIAL_ACCOUNT_CONNECTION_GUIDE.md`](SOCIAL_ACCOUNT_CONNECTION_GUIDE.md), [`PLATFORM_INTEGRATION_GUIDE.md`](PLATFORM_INTEGRATION_GUIDE.md), [`PUBLISHING_SCHEDULER_GUIDE.md`](PUBLISHING_SCHEDULER_GUIDE.md), [`PUBLISHING_SECURITY.md`](PUBLISHING_SECURITY.md), [`MEDIA_DELIVERY_ARCHITECTURE.md`](MEDIA_DELIVERY_ARCHITECTURE.md), [`PHASE_7_COMPLETION.md`](PHASE_7_COMPLETION.md)
- Phase 8 Analytics & Platform Guides: [`ANALYTICS_ARCHITECTURE.md`](ANALYTICS_ARCHITECTURE.md), [`ANALYTICS_METRIC_DICTIONARY.md`](ANALYTICS_METRIC_DICTIONARY.md), [`ANALYTICS_SYNC_GUIDE.md`](ANALYTICS_SYNC_GUIDE.md), [`ANALYTICS_DASHBOARD_USER_GUIDE.md`](ANALYTICS_DASHBOARD_USER_GUIDE.md), [`AI_PERFORMANCE_INTELLIGENCE.md`](AI_PERFORMANCE_INTELLIGENCE.md), [`ANALYTICS_REPORTING_GUIDE.md`](ANALYTICS_REPORTING_GUIDE.md), [`ANALYTICS_SECURITY.md`](ANALYTICS_SECURITY.md), [`PHASE_8_COMPLETION.md`](PHASE_8_COMPLETION.md)
- Platform Integration Guides: [`META_FACEBOOK_PAGES_INTEGRATION.md`](META_FACEBOOK_PAGES_INTEGRATION.md), [`META_INSTAGRAM_BUSINESS_INTEGRATION.md`](META_INSTAGRAM_BUSINESS_INTEGRATION.md), [`LINKEDIN_INTEGRATION.md`](LINKEDIN_INTEGRATION.md), [`X_PLATFORM_INTEGRATION.md`](X_PLATFORM_INTEGRATION.md), [`YOUTUBE_INTEGRATION.md`](YOUTUBE_INTEGRATION.md), [`TIKTOK_INTEGRATION.md`](TIKTOK_INTEGRATION.md), [`SOCIAL_PLATFORM_API_CAPABILITY_MATRIX.md`](SOCIAL_PLATFORM_API_CAPABILITY_MATRIX.md)

---

## Installation

1. **Clone the repository and install dependencies**:
   ```bash
   composer install
   npm install
   ```

2. **Environment setup**:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. **Configure MySQL 8 in `.env`** and run migrations:
   ```bash
   php artisan migrate
   php artisan storage:link
   ```

4. **Build frontend assets**:
   ```bash
   npm run build
   # Or during development:
   npm run dev
   ```

5. **Start the application**:
   ```bash
   php artisan serve
   ```
   Register the first user at `/register` — the first registered user automatically becomes the organization owner.

---

## Environment Variables

Key variables in `.env`:

| Variable | Description | Example |
|---|---|---|
| `APP_URL` | Application base URL | `http://localhost:8000` |
| `DB_CONNECTION` | Database driver | `mysql` |
| `DB_HOST` | MySQL 8 host | `127.0.0.1` |
| `DB_PORT` | MySQL 8 port | `3306` |
| `DB_DATABASE` | Database name | `ai_social_media_manager` |
| `DB_USERNAME` | Database user | `root` |
| `DB_PASSWORD` | Database password | `secret` |
| `QUEUE_CONNECTION` | Queue driver (no Redis) | `database` |
| `CACHE_STORE` | Cache driver | `database` |
| `GOOGLE_CLIENT_ID` | Google OAuth 2.0 Client ID | `...apps.googleusercontent.com` |
| `GOOGLE_CLIENT_SECRET` | Google OAuth 2.0 Client Secret | `GOCSPX-...` |
| `GOOGLE_DRIVE_REDIRECT_URI` | OAuth callback URL | `${APP_URL}/integrations/google-drive/callback` |
| `GEMINI_API_KEY` | Google Gemini API Key | `AIza...` |
| `GEMINI_DEFAULT_MODEL` | Default Gemini model | `gemini-2.5-flash` |
| `APP_INSTALLED` | Installation wizard lock flag | `false` |

---

## Additional Documentation

- [Installation Wizard Guide](INSTALLATION.md)
- [Database Compatibility (MySQL 8+ & MariaDB 10.11+)](DATABASE_COMPATIBILITY.md)
- [AI Architecture (Phase 2)](AI_ARCHITECTURE.md)
- [Research Architecture (Phase 3)](RESEARCH_ARCHITECTURE.md)
- [Research Provider Setup](RESEARCH_PROVIDER_SETUP.md)
- [UI & UX Design System](UI_DESIGN_SYSTEM.md)
- [Content Planning Architecture (Phase 4)](CONTENT_PLANNING_ARCHITECTURE.md)
- [Phase 2 Completion Report](PHASE_2_COMPLETION.md)
- [Phase 3 Completion Report](PHASE_3_COMPLETION.md)
- [Phase 4 Completion Report](PHASE_4_COMPLETION.md)

---

## Queue Worker Configuration

The platform uses Laravel's **database** queue driver (`QUEUE_CONNECTION=database`). Run a worker in development or under Supervisor/systemd in production:

```bash
php artisan queue:work database --tries=3 --timeout=120
```

---

## Scheduler Configuration

Add the standard Laravel Scheduler cron entry (every minute) on your server:

```cron
* * * * * cd /path-to-project && php artisan schedule:run >> /dev/null 2>&1
```

For local development, run:

```bash
php artisan schedule:work
```

---

## Google OAuth 2.0 & Drive API Setup

1. Open the [Google Cloud Console](https://console.cloud.google.com/).
2. Create or select a project and enable the **Google Drive API**.
3. Configure the **OAuth consent screen** (External or Internal) and add the following scopes:
   - `https://www.googleapis.com/auth/drive.file`
   - `https://www.googleapis.com/auth/userinfo.email`
   - `https://www.googleapis.com/auth/userinfo.profile`
4. Create **OAuth 2.0 Client ID** credentials (Web application).
5. Add the authorized redirect URI:
   ```text
   http://localhost:8000/integrations/google-drive/callback
   ```
   (Update domain for staging/production.)
6. Copy the Client ID and Client Secret into `.env` as `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET`.
7. Sign in as the **organization owner** and connect Google Drive under **Google Drive** in the sidebar.

---

## Running Automated Tests

```bash
php artisan test
```
