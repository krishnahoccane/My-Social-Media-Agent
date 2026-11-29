# Installation Guide

## Web-Based Installation Wizard

On a fresh installation (before `storage/app/installed.lock` exists), visiting the application redirects to `/install`.

### Wizard Steps

1. **System Requirements (`SystemRequirementsChecker`)**
   - Verifies PHP 8.3+, required extensions (`pdo`, `pdo_mysql`, `openssl`, `mbstring`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo`, `curl`, `bcmath`), Composer dependencies, writable `storage/` and `bootstrap/cache/` directories, `.env` writability, and memory/upload limits.
   - Blocks continuation if any mandatory requirement fails.

2. **Database Configuration (`DatabaseConnectionTester`)**
   - Supports **MySQL 8.0+** and **MariaDB 10.11+**.
   - Requires a successful **Test Connection** before continuing. Migrations are not executed until installation is finalized.

3. **Optional Redis Configuration (`RedisConnectionTester`)**
   - Redis is completely optional.
   - **Skip Redis**: Configures `QUEUE_CONNECTION=database`, `CACHE_STORE=database`, and `SESSION_DRIVER=database`.
   - **Enable Redis**: Configures Redis host, port, optional password, and DB index, with a **Test Redis** button.

4. **Optional SMTP Configuration (`SMTPConfigurationService`)**
   - Optional outgoing email setup with a **Send Test Email** check.
   - If skipped, a warning banner is shown to Super Administrators on the dashboard.

5. **Super Administrator Creation (`InstallationService`)**
   - Creates the system-wide Super Administrator (`is_super_admin = true`) with hashed password.
   - Persists `.env`, runs `php artisan migrate --force`, and atomically writes `storage/app/installed.lock`.
   - Permanently locks `/install` (`403 Forbidden`) and redirects to `/login`.

---

## Security & CLI-Only Recovery

- No public reinstall endpoint exists.
- Credentials are never sent back to the browser.
- To reset the installation lock from the server CLI only:

```bash
php artisan app:install-reset --force
```
