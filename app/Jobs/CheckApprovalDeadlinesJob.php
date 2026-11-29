<?php

namespace App\Jobs;

use App\Services\Approval\ApprovalAuditService;
use App\Services\Approval\ApprovalDeadlineService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class CheckApprovalDeadlinesJob implements ShouldQueue
{
    use Queueable;

    public function handle(ApprovalDeadlineService $deadlineService, ApprovalAuditService $auditService): void
    {
        $overdue = $deadlineService->detectOverdueSubmissions();

        foreach ($overdue as $submission) {
            // Flag overdue notification timestamp ONLY — never auto-approve or auto-reject.
            $submission->update(['overdue_notified_at' => now()]);
            $auditService->log(
                $submission,
                'deadline_overdue',
                'Approval deadline passed. Submission flagged as overdue for reviewer attention.'
            );
        }
    }
}
