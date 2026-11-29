<?php

namespace App\Console\Commands;

use App\Jobs\SendApprovalReminderJob;
use App\Models\ContentBatch;
use App\Services\Approval\ApprovalWorkflowService;
use Illuminate\Console\Command;

class ApprovalsSendRemindersCommand extends Command
{
    protected $signature = 'approvals:send-reminders';
    protected $description = 'Dispatch daily brand-timezone approval reminders for active batches';

    public function handle(ApprovalWorkflowService $workflowService): int
    {
        $count = 0;
        ContentBatch::with('brand')->chunkById(100, function ($batches) use ($workflowService, &$count): void {
            foreach ($batches as $batch) {
                if (! $batch->brand) {
                    continue;
                }
                $settings = $workflowService->getOrCreateSettings($batch->brand);
                $tz = $batch->brand->timezone ?: 'UTC';
                $localHm = now('UTC')->setTimezone($tz)->format('H:i');

                if ($localHm >= ($settings->reminder_time ?: '10:00')) {
                    SendApprovalReminderJob::dispatch($batch->id);
                    $count++;
                }
            }
        });

        $this->info("Dispatched {$count} approval reminder job(s).");

        return self::SUCCESS;
    }
}
