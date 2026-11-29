<?php

namespace Tests\Feature;

use App\Livewire\Installation\InstallWizard;
use App\Models\User;
use App\Services\Installation\DatabaseConnectionTester;
use App\Services\Installation\InstallationService;
use App\Services\Installation\InstallationStatusService;
use App\Services\Installation\RedisConnectionTester;
use App\Services\Installation\SystemRequirementsChecker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class InstallationWizardTest extends TestCase
{
    use RefreshDatabase;

    protected string $tempLockFile;
    protected string $tempEnvFile;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tempLockFile = storage_path('app/test_installed_' . uniqid() . '.lock');
        $this->tempEnvFile = storage_path('app/test_env_' . uniqid());
        File::put($this->tempEnvFile, "APP_NAME=Laravel\nDB_CONNECTION=mysql\n");

        config()->set('installer.lock_file', $this->tempLockFile);
        config()->set('installer.env_file', $this->tempEnvFile);
        config()->set('installer.enforce_in_tests', true);
    }

    protected function tearDown(): void
    {
        File::delete($this->tempLockFile);
        File::delete($this->tempEnvFile);
        parent::tearDown();
    }

    public function test_uninstalled_app_redirects_to_install_wizard(): void
    {
        $this->get('/login')->assertRedirect(route('install.index'));
        $this->get(route('install.index'))->assertOk();
    }

    public function test_system_requirements_checker_returns_valid_structure(): void
    {
        $result = app(SystemRequirementsChecker::class)->check();

        $this->assertArrayHasKey('checks', $result);
        $this->assertArrayHasKey('can_proceed', $result);
        $this->assertArrayHasKey('summary', $result);
        $this->assertTrue($result['can_proceed']);
    }

    public function test_database_and_redis_testers_handle_failures_gracefully(): void
    {
        $dbResult = app(DatabaseConnectionTester::class)->test([
            'driver' => 'pgsql',
            'host' => '127.0.0.1',
            'port' => 5432,
            'database' => 'test',
            'username' => 'root',
            'password' => '',
        ]);
        $this->assertFalse($dbResult['success']);

        $redisResult = app(RedisConnectionTester::class)->test([
            'host' => '127.0.0.1',
            'port' => 63999,
            'password' => null,
            'database' => 0,
        ]);
        $this->assertFalse($redisResult['success']);
    }

    public function test_wizard_completes_installation_creates_super_admin_and_locks_installer(): void
    {
        $mockTester = new class extends DatabaseConnectionTester
        {
            public function test(array $config): array
            {
                return [
                    'success' => true,
                    'engine' => 'MySQL',
                    'version' => '8.0.36',
                    'message' => 'Connected to MySQL (8.0.36).',
                ];
            }
        };
        $this->app->instance(DatabaseConnectionTester::class, $mockTester);

        Livewire::test(InstallWizard::class)
            ->assertSet('step', 1)
            ->call('nextStep')
            ->assertSet('step', 2)
            // Cannot advance without testing DB connection
            ->call('nextStep')
            ->assertSet('step', 2)
            ->set('dbDriver', 'mariadb')
            ->set('dbDatabase', 'social_ai_db')
            ->call('testDatabaseConnection')
            ->assertSet('dbTested', true)
            ->call('nextStep')
            ->assertSet('step', 3)
            ->call('skipRedis')
            ->assertSet('step', 4)
            ->call('skipSmtp')
            ->assertSet('step', 5)
            ->set('adminName', 'System Super Admin')
            ->set('adminEmail', 'superadmin@example.com')
            ->set('adminPassword', 'SuperSecret123!')
            ->set('adminPasswordConfirmation', 'SuperSecret123!')
            ->call('completeInstallation')
            ->assertRedirect(route('login'));

        $this->assertTrue(app(InstallationStatusService::class)->isInstalled());
        $this->assertDatabaseHas('users', [
            'email' => 'superadmin@example.com',
            'is_super_admin' => true,
        ]);

        $envContent = File::get($this->tempEnvFile);
        $this->assertStringContainsString('DB_CONNECTION=mariadb', $envContent);
        $this->assertStringContainsString('QUEUE_CONNECTION=database', $envContent);
        $this->assertStringContainsString('APP_INSTALLED=true', $envContent);

        // Installer must be permanently blocked after completion
        $this->get(route('install.index'))->assertForbidden();

        // Duplicate installation must fail
        $this->expectException(RuntimeException::class);
        app(InstallationService::class)->complete([
            'database' => ['driver' => 'sqlite', 'host' => '127.0.0.1', 'port' => 3306, 'database' => ':memory:', 'username' => 'root', 'password' => ''],
            'redis' => ['enabled' => false],
            'smtp' => ['enabled' => false],
            'admin' => ['name' => 'Dup', 'email' => 'dup@example.com', 'password' => 'Password123!'],
        ]);
    }

    public function test_cli_reset_command_removes_lock(): void
    {
        app(InstallationStatusService::class)->createLock(['super_admin_email' => 'a@b.com']);
        $this->assertTrue(app(InstallationStatusService::class)->isInstalled());

        $this->artisan('app:install-reset', ['--force' => true])
            ->assertExitCode(0);

        $this->assertFalse(app(InstallationStatusService::class)->isInstalled());
    }
}
