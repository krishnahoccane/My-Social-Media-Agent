<?php

namespace App\Jobs;

use App\Models\ApprovalSubmission;
use App\Services\Approval\ApprovalNotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendApprovalSubmissionNotificationJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly int $submissionId) {}

    public function handle(ApprovalNotificationService $notificationService): void
    {
        $submission = ApprovalSubmission::with(['brand', 'assignments'])->find($this->submissionId);
        if (! $submission) {
            return;
        }

        $notificationService->notifySubmission($submission);
    }
}
