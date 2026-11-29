<?php

namespace App\Console\Commands;

use App\Services\Installation\EnvironmentConfigurationService;
use App\Services\Installation\InstallationStatusService;
use Illuminate\Console\Command;

class InstallResetCommand extends Command
{
    protected $signature = 'app:install-reset {--force : Confirm resetting the installation lock}';

    protected $description = 'CLI-only recovery command to remove the installation lock so the setup wizard can be re-run.';

    public function handle(
        InstallationStatusService $statusService,
        EnvironmentConfigurationService $envService
    ): int {
        if (! $this->option('force')) {
            $this->error('This command removes the installation lock. Re-run with --force to proceed.');

            return self::FAILURE;
        }

        $statusService->removeLock();
        $envService->update(['APP_INSTALLED' => false]);

        $this->info('Installation lock removed. You may now run the installation wizard at /install.');

        return self::SUCCESS;
    }
}
