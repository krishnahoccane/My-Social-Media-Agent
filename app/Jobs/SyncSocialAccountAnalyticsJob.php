<?php

namespace App\Jobs;

use App\Models\SocialAccount;
use App\Services\Analytics\SocialAnalyticsSyncService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SyncSocialAccountAnalyticsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public readonly int $socialAccountId) {}

    public function handle(SocialAnalyticsSyncService $syncService): void
    {
        $account = SocialAccount::with('brand')->find($this->socialAccountId);
        if (! $account || ! $account->is_active) {
            return;
        }

        $syncService->syncAccount($account);
    }
}
