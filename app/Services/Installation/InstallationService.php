<?php

namespace App\Services\Installation;

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class InstallationService
{
    public function __construct(
        protected InstallationStatusService $statusService,
        protected DatabaseConnectionTester $databaseTester,
        protected EnvironmentConfigurationService $envService
    ) {}

    /**
     * @param  array{
     *   database: array{driver: string, host: string, port: int|string, database: string, username: string, password: ?string},
     *   redis: array{enabled: bool, host?: ?string, port?: int|string|null, password?: ?string, database?: int|string|null},
     *   smtp: array{enabled: bool, host?: ?string, port?: int|string|null, encryption?: ?string, username?: ?string, password?: ?string, from_address?: ?string, from_name?: ?string},
     *   admin: array{name: string, email: string, password: string}
     * }  $payload
     */
    public function complete(array $payload): User
    {
        if ($this->statusService->isInstalled()) {
            throw new RuntimeException('Application is already installed.');
        }

        // Re-validate DB connection unless running in-memory sqlite during unit tests
        $db = $payload['database'];
        if (! app()->runningUnitTests() || ($db['driver'] ?? '') !== 'sqlite') {
            $dbTest = $this->databaseTester->test($db);
            if (! $dbTest['success']) {
                throw new RuntimeException($dbTest['message']);
            }
        }

        $redis = $payload['redis'];
        $redisEnabled = (bool) ($redis['enabled'] ?? false) && extension_loaded('redis');

        $smtp = $payload['smtp'];
        $smtpEnabled = (bool) ($smtp['enabled'] ?? false) && ! empty($smtp['host']);

        $envUpdates = [
            'DB_CONNECTION' => $db['driver'],
            'DB_HOST' => $db['host'] ?? '127.0.0.1',
            'DB_PORT' => (string) ($db['port'] ?? 3306),
            'DB_DATABASE' => $db['database'],
            'DB_USERNAME' => $db['username'] ?? 'root',
            'DB_PASSWORD' => $db['password'] ?? '',
            'QUEUE_CONNECTION' => $redisEnabled ? 'redis' : 'database',
            'CACHE_STORE' => $redisEnabled ? 'redis' : 'database',
            'SESSION_DRIVER' => $redisEnabled ? 'redis' : 'database',
            'REDIS_HOST' => $redisEnabled ? ($redis['host'] ?? '127.0.0.1') : '127.0.0.1',
            'REDIS_PORT' => $redisEnabled ? (string) ($redis['port'] ?? 6379) : '6379',
            'REDIS_PASSWORD' => $redisEnabled ? ($redis['password'] ?? null) : null,
            'REDIS_DB' => $redisEnabled ? (string) ($redis['database'] ?? 0) : '0',
            'MAIL_MAILER' => $smtpEnabled ? 'smtp' : 'log',
            'MAIL_HOST' => $smtpEnabled ? ($smtp['host'] ?? '127.0.0.1') : '127.0.0.1',
            'MAIL_PORT' => $smtpEnabled ? (string) ($smtp['port'] ?? 587) : '2525',
            'MAIL_USERNAME' => $smtpEnabled ? ($smtp['username'] ?? null) : null,
            'MAIL_PASSWORD' => $smtpEnabled ? ($smtp['password'] ?? null) : null,
            'MAIL_ENCRYPTION' => $smtpEnabled ? ($smtp['encryption'] ?? 'tls') : null,
            'MAIL_FROM_ADDRESS' => $smtpEnabled ? ($smtp['from_address'] ?? 'hello@example.com') : 'hello@example.com',
            'MAIL_FROM_NAME' => $smtpEnabled ? ($smtp['from_name'] ?? config('app.name')) : config('app.name'),
            'APP_INSTALLED' => true,
        ];

        $this->envService->update($envUpdates);

        if (! app()->runningUnitTests()) {
            Config::set('database.default', $db['driver']);
            Config::set("database.connections.{$db['driver']}.host", $db['host']);
            Config::set("database.connections.{$db['driver']}.port", $db['port']);
            Config::set("database.connections.{$db['driver']}.database", $db['database']);
            Config::set("database.connections.{$db['driver']}.username", $db['username']);
            Config::set("database.connections.{$db['driver']}.password", $db['password'] ?? '');
            DB::purge($db['driver']);
            Artisan::call('migrate', ['--force' => true]);
        }

        $adminData = $payload['admin'];

        $superAdmin = DB::transaction(function () use ($adminData): User {
            return User::create([
                'name' => $adminData['name'],
                'email' => $adminData['email'],
                'password' => $adminData['password'],
                'is_super_admin' => true,
                'email_verified_at' => now(),
            ]);
        });

        $this->statusService->createLock([
            'super_admin_id' => $superAdmin->id,
            'super_admin_email' => $superAdmin->email,
            'db_driver' => $db['driver'],
            'redis_enabled' => $redisEnabled,
            'smtp_enabled' => $smtpEnabled,
        ]);

        return $superAdmin;
    }
}
