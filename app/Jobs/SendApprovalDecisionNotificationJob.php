<?php

namespace App\Jobs;

use App\Models\ApprovalSubmission;
use App\Services\Approval\ApprovalNotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendApprovalDecisionNotificationJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $submissionId,
        public readonly string $decisionLabel,
        public readonly ?string $comment = null
    ) {}

    public function handle(ApprovalNotificationService $notificationService): void
    {
        $submission = ApprovalSubmission::with(['brand', 'submitter'])->find($this->submissionId);
        if (! $submission) {
            return;
        }

        $notificationService->notifyDecision($submission, $this->decisionLabel, $this->comment);
    }
}
