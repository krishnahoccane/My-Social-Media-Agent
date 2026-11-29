<?php

namespace App\Livewire\Installation;

use App\Services\Installation\DatabaseConnectionTester;
use App\Services\Installation\InstallationService;
use App\Services\Installation\InstallationStatusService;
use App\Services\Installation\RedisConnectionTester;
use App\Services\Installation\SMTPConfigurationService;
use App\Services\Installation\SystemRequirementsChecker;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;
use Throwable;

class InstallWizard extends Component
{
    public int $step = 1;

    // Step 1
    public array $requirements = [];
    public bool $requirementsPassed = false;

    // Step 2: Database
    public string $dbDriver = 'mysql';
    public string $dbHost = '127.0.0.1';
    public string $dbPort = '3306';
    public string $dbDatabase = 'ai_social_media_manager';
    public string $dbUsername = 'root';
    public string $dbPassword = '';
    public bool $dbTested = false;
    public ?string $dbTestMessage = null;
    public ?bool $dbTestSuccess = null;

    // Step 3: Optional Redis
    public bool $redisEnabled = false;
    public string $redisHost = '127.0.0.1';
    public string $redisPort = '6379';
    public string $redisPassword = '';
    public string $redisDatabase = '0';
    public ?string $redisTestMessage = null;
    public ?bool $redisTestSuccess = null;

    // Step 4: Optional SMTP
    public bool $smtpEnabled = false;
    public string $smtpHost = '';
    public string $smtpPort = '587';
    public string $smtpEncryption = 'tls';
    public string $smtpUsername = '';
    public string $smtpPassword = '';
    public string $smtpFromAddress = '';
    public string $smtpFromName = 'AI Social Media Manager';
    public string $smtpTestRecipient = '';
    public ?string $smtpTestMessage = null;
    public ?bool $smtpTestSuccess = null;

    // Step 5: Super Admin
    public string $adminName = '';
    public string $adminEmail = '';
    public string $adminPassword = '';
    public string $adminPasswordConfirmation = '';

    public ?string $installError = null;

    public function mount(
        InstallationStatusService $statusService,
        SystemRequirementsChecker $requirementsChecker
    ): void {
        if ($statusService->isInstalled()) {
            abort(403, 'Application is already installed.');
        }

        $this->refreshRequirements($requirementsChecker);
    }

    public function refreshRequirements(SystemRequirementsChecker $requirementsChecker): void
    {
        $result = $requirementsChecker->check();
        $this->requirements = $result;
        $this->requirementsPassed = $result['can_proceed'];
    }

    public function updatedDbDriver(): void
    {
        $this->resetDbTest();
    }

    public function updatedDbHost(): void
    {
        $this->resetDbTest();
    }

    public function updatedDbPort(): void
    {
        $this->resetDbTest();
    }

    public function updatedDbDatabase(): void
    {
        $this->resetDbTest();
    }

    public function updatedDbUsername(): void
    {
        $this->resetDbTest();
    }

    public function updatedDbPassword(): void
    {
        $this->resetDbTest();
    }

    protected function resetDbTest(): void
    {
        $this->dbTested = false;
        $this->dbTestMessage = null;
        $this->dbTestSuccess = null;
    }

    public function testDatabaseConnection(DatabaseConnectionTester $tester): void
    {
        $this->validate([
            'dbDriver' => ['required', 'in:mysql,mariadb'],
            'dbHost' => ['required', 'string', 'max:255'],
            'dbPort' => ['required', 'integer', 'min:1', 'max:65535'],
            'dbDatabase' => ['required', 'string', 'max:128'],
            'dbUsername' => ['required', 'string', 'max:128'],
            'dbPassword' => ['nullable', 'string', 'max:255'],
        ]);

        $result = $tester->test([
            'driver' => $this->dbDriver,
            'host' => $this->dbHost,
            'port' => $this->dbPort,
            'database' => $this->dbDatabase,
            'username' => $this->dbUsername,
            'password' => $this->dbPassword,
        ]);

        $this->dbTested = $result['success'];
        $this->dbTestSuccess = $result['success'];
        $this->dbTestMessage = $result['message'];
    }

    public function testRedisConnection(RedisConnectionTester $tester): void
    {
        $this->validate([
            'redisHost' => ['required', 'string', 'max:255'],
            'redisPort' => ['required', 'integer', 'min:1', 'max:65535'],
            'redisPassword' => ['nullable', 'string', 'max:255'],
            'redisDatabase' => ['required', 'integer', 'min:0', 'max:15'],
        ]);

        $result = $tester->test([
            'host' => $this->redisHost,
            'port' => $this->redisPort,
            'password' => $this->redisPassword !== '' ? $this->redisPassword : null,
            'database' => $this->redisDatabase,
        ]);

        $this->redisTestSuccess = $result['success'];
        $this->redisTestMessage = $result['message'];
    }

    public function sendTestEmail(SMTPConfigurationService $smtpService): void
    {
        $this->validate([
            'smtpHost' => ['required', 'string', 'max:255'],
            'smtpPort' => ['required', 'integer', 'min:1', 'max:65535'],
            'smtpEncryption' => ['nullable', 'in:tls,ssl,none'],
            'smtpUsername' => ['nullable', 'string', 'max:255'],
            'smtpPassword' => ['nullable', 'string', 'max:255'],
            'smtpFromAddress' => ['required', 'email', 'max:255'],
            'smtpFromName' => ['required', 'string', 'max:255'],
            'smtpTestRecipient' => ['required', 'email', 'max:255'],
        ]);

        $result = $smtpService->sendTestEmail([
            'host' => $this->smtpHost,
            'port' => $this->smtpPort,
            'encryption' => $this->smtpEncryption === 'none' ? null : $this->smtpEncryption,
            'username' => $this->smtpUsername ?: null,
            'password' => $this->smtpPassword ?: null,
            'from_address' => $this->smtpFromAddress,
            'from_name' => $this->smtpFromName,
        ], $this->smtpTestRecipient);

        $this->smtpTestSuccess = $result['success'];
        $this->smtpTestMessage = $result['message'];
    }

    public function nextStep(): void
    {
        if ($this->step === 1) {
            if (! $this->requirementsPassed) {
                return;
            }
            $this->step = 2;

            return;
        }

        if ($this->step === 2) {
            if (! $this->dbTested) {
                $this->dbTestSuccess = false;
                $this->dbTestMessage = 'Please test and validate the database connection before continuing.';

                return;
            }
            $this->step = 3;

            return;
        }

        if ($this->step === 3) {
            if ($this->redisEnabled) {
                $this->validate([
                    'redisHost' => ['required', 'string', 'max:255'],
                    'redisPort' => ['required', 'integer', 'min:1', 'max:65535'],
                    'redisDatabase' => ['required', 'integer', 'min:0', 'max:15'],
                ]);
            }
            $this->step = 4;

            return;
        }

        if ($this->step === 4) {
            if ($this->smtpEnabled) {
                $this->validate([
                    'smtpHost' => ['required', 'string', 'max:255'],
                    'smtpPort' => ['required', 'integer', 'min:1', 'max:65535'],
                    'smtpFromAddress' => ['required', 'email', 'max:255'],
                    'smtpFromName' => ['required', 'string', 'max:255'],
                ]);
            }
            $this->step = 5;
        }
    }

    public function skipRedis(): void
    {
        $this->redisEnabled = false;
        $this->redisTestMessage = null;
        $this->redisTestSuccess = null;
        $this->step = 4;
    }

    public function skipSmtp(): void
    {
        $this->smtpEnabled = false;
        $this->smtpTestMessage = null;
        $this->smtpTestSuccess = null;
        $this->step = 5;
    }

    public function previousStep(): void
    {
        if ($this->step > 1) {
            $this->step--;
        }
    }

    public function completeInstallation(
        InstallationStatusService $statusService,
        InstallationService $installationService
    ) {
        if ($statusService->isInstalled()) {
            abort(403, 'Application is already installed.');
        }

        $this->installError = null;

        $this->validate([
            'adminName' => ['required', 'string', 'max:255'],
            'adminEmail' => ['required', 'string', 'email', 'max:255'],
            'adminPassword' => ['required', 'same:adminPasswordConfirmation', Password::defaults()],
        ]);

        try {
            $installationService->complete([
                'database' => [
                    'driver' => $this->dbDriver,
                    'host' => $this->dbHost,
                    'port' => $this->dbPort,
                    'database' => $this->dbDatabase,
                    'username' => $this->dbUsername,
                    'password' => $this->dbPassword,
                ],
                'redis' => [
                    'enabled' => $this->redisEnabled,
                    'host' => $this->redisHost,
                    'port' => $this->redisPort,
                    'password' => $this->redisPassword ?: null,
                    'database' => $this->redisDatabase,
                ],
                'smtp' => [
                    'enabled' => $this->smtpEnabled,
                    'host' => $this->smtpHost,
                    'port' => $this->smtpPort,
                    'encryption' => $this->smtpEncryption === 'none' ? null : $this->smtpEncryption,
                    'username' => $this->smtpUsername ?: null,
                    'password' => $this->smtpPassword ?: null,
                    'from_address' => $this->smtpFromAddress,
                    'from_name' => $this->smtpFromName,
                ],
                'admin' => [
                    'name' => $this->adminName,
                    'email' => $this->adminEmail,
                    'password' => $this->adminPassword,
                ],
            ]);

            session()->flash('success', 'Installation completed successfully. Please sign in with your super administrator account.');

            return redirect()->route('login');
        } catch (Throwable $e) {
            $this->installError = $e->getMessage();
        }
    }

    public function render()
    {
        return view('livewire.installation.install-wizard');
    }
}
