<?php

namespace App\Console\Commands;

use App\Enums\PublishingDestinationStatus;
use App\Models\SocialPublishingDestination;
use App\Services\Publishing\SocialPublishingExecutionService;
use Illuminate\Console\Command;

class PublishingReconcileStatusCommand extends Command
{
    protected $signature = 'publishing:reconcile-status';
    protected $description = 'Poll asynchronous platform publishing containers for completion';

    public function handle(SocialPublishingExecutionService $executionService): int
    {
        $pending = SocialPublishingDestination::where('status', PublishingDestinationStatus::AwaitingPlatformProcessing->value)
            ->whereNotNull('remote_container_id')
            ->get();

        foreach ($pending as $destination) {
            $executionService->reconcileAwaitingDestination($destination);
        }

        $this->info("Reconciled {$pending->count()} awaiting publishing destination(s).");

        return self::SUCCESS;
    }
}
