<?php

namespace App\Jobs;

use App\Models\ContentBatch;
use App\Services\Approval\ApprovalNotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendApprovalReminderJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly int $batchId) {}

    public function handle(ApprovalNotificationService $notificationService): void
    {
        $batch = ContentBatch::with('brand')->find($this->batchId);
        if (! $batch) {
            return;
        }

        $notificationService->sendDailyBatchReminder($batch);
    }
}
