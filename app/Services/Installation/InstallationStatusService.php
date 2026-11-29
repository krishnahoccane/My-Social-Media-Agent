<?php

namespace App\Services\Installation;

use Illuminate\Support\Facades\File;
use RuntimeException;

class InstallationStatusService
{
    public function lockFilePath(): string
    {
        return (string) config('installer.lock_file', storage_path('app/installed.lock'));
    }

    public function isInstalled(): bool
    {
        return File::exists($this->lockFilePath());
    }

    public function shouldEnforceInstaller(): bool
    {
        if (app()->runningUnitTests() && ! config('installer.enforce_in_tests', false)) {
            return false;
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function createLock(array $metadata = []): void
    {
        $path = $this->lockFilePath();
        $dir = dirname($path);

        if (! File::isDirectory($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        $handle = @fopen($path, 'x');
        if ($handle === false) {
            throw new RuntimeException('Application is already installed (lock file exists).');
        }

        try {
            if (! flock($handle, LOCK_EX)) {
                throw new RuntimeException('Unable to acquire installation lock.');
            }

            $payload = json_encode(array_merge([
                'installed_at' => now()->toIso8601String(),
                'php_version' => PHP_VERSION,
                'laravel_version' => app()->version(),
            ], $metadata), JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);

            fwrite($handle, $payload);
            fflush($handle);
            flock($handle, LOCK_UN);
        } finally {
            fclose($handle);
        }
    }

    public function removeLock(): void
    {
        $path = $this->lockFilePath();
        if (File::exists($path)) {
            File::delete($path);
        }
    }

    public function smtpWarning(): ?string
    {
        $mailer = (string) config('mail.default');
        $host = (string) config('mail.mailers.smtp.host');

        if (in_array($mailer, ['log', 'array'], true) || $host === '' || $host === '127.0.0.1' && empty(config('mail.mailers.smtp.username'))) {
            if ($mailer !== 'smtp' || $host === '') {
                return 'SMTP email delivery is not configured yet. Outgoing emails are currently disabled or logged locally.';
            }
        }

        return null;
    }
}
