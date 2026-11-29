<?php

namespace App\Console\Commands;

use App\Enums\ConnectionStatus;
use App\Jobs\SyncSocialAccountAnalyticsJob;
use App\Models\SocialAccount;
use Illuminate\Console\Command;

class AnalyticsSyncCommand extends Command
{
    protected $signature = 'analytics:sync';
    protected $description = 'Dispatch queued analytics synchronization for connected social accounts';

    public function handle(): int
    {
        $count = 0;
        SocialAccount::where('is_active', true)
            ->whereIn('status', [ConnectionStatus::Connected->value, ConnectionStatus::ExpiringSoon->value])
            ->chunkById(100, function ($accounts) use (&$count): void {
                foreach ($accounts as $account) {
                    SyncSocialAccountAnalyticsJob::dispatch($account->id);
                    $count++;
                }
            });

        $this->info("Dispatched {$count} analytics sync job(s).");

        return self::SUCCESS;
    }
}
