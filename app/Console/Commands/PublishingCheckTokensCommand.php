<?php

namespace App\Console\Commands;

use App\Models\SocialAccount;
use App\Services\Publishing\SocialOAuthService;
use Illuminate\Console\Command;

class PublishingCheckTokensCommand extends Command
{
    protected $signature = 'publishing:check-tokens';
    protected $description = 'Evaluate social account token health and refresh expiring OAuth tokens';

    public function handle(SocialOAuthService $oAuthService): int
    {
        $checked = 0;
        SocialAccount::where('is_active', true)->chunkById(100, function ($accounts) use ($oAuthService, &$checked): void {
            foreach ($accounts as $account) {
                $oAuthService->refreshIfNeeded($account);
                $oAuthService->evaluateHealth($account);
                $checked++;
            }
        });

        $this->info("Checked {$checked} social account(s).");

        return self::SUCCESS;
    }
}
