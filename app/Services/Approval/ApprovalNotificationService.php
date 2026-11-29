<?php

namespace App\Services\Approval;

use App\Models\ApprovalNotificationLog;
use App\Models\ApprovalSubmission;
use App\Models\Brand;
use App\Models\ContentBatch;
use App\Models\OrganizationMember;
use App\Models\User;
use App\Notifications\ApprovalNotification;
use App\Services\Approval\Contracts\WhatsAppChannelInterface;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Throwable;

class ApprovalNotificationService
{
    public function __construct(
        protected ApprovalWorkflowService $workflowService,
        protected ApprovalAssignmentService $assignmentService,
        protected ApprovalDeadlineService $deadlineService,
        protected WhatsAppChannelInterface $whatsAppChannel
    ) {}

    public function notifySubmission(ApprovalSubmission $submission): void
    {
        $reviewers = $this->assignmentService->activeStageReviewers($submission);
        if ($reviewers->isEmpty()) {
            $reviewers = $this->brandManagers($submission->brand);
        }

        $url = route('approvals.review', $submission);
        foreach ($reviewers as $reviewer) {
            $this->dispatchToUser(
                brand: $submission->brand,
                recipient: $reviewer,
                type: 'submission_received',
                title: "Approval requested: {$submission->title}",
                message: "{$submission->brand->name}: '{$submission->title}' was submitted for review.",
                actionUrl: $url,
                submission: $submission
            );
        }
    }

    public function notifyDecision(ApprovalSubmission $submission, string $decisionLabel, ?string $comment = null): void
    {
        $submitter = $submission->submitter;
        if (! $submitter) {
            return;
        }

        $url = route('approvals.review', $submission);
        $this->dispatchToUser(
            brand: $submission->brand,
            recipient: $submitter,
            type: 'decision_' . strtolower(str_replace(' ', '_', $decisionLabel)),
            title: "Decision ({$decisionLabel}): {$submission->title}",
            message: "{$submission->brand->name}: '{$submission->title}' is now {$decisionLabel}." . ($comment ? " Note: {$comment}" : ''),
            actionUrl: $url,
            submission: $submission
        );
    }

    public function sendDailyBatchReminder(ContentBatch $batch, ?Carbon $nowUtc = null): int
    {
        $brand = $batch->brand()->with('organization')->first();
        if (! $brand) {
            return 0;
        }

        $window = $this->deadlineService->activeApprovalWindow($batch, $nowUtc);
        if (! $window) {
            return 0;
        }

        $summary = $this->deadlineService->summarizeBatch($batch);
        $pendingCount = $summary['pending_initial_approvals'] + $summary['pending_final_approvals'] + $summary['revision_requests'];
        if ($pendingCount === 0 && $summary['overdue_submissions'] === 0) {
            return 0;
        }

        $tz = $brand->timezone ?: 'UTC';
        $localDate = ($nowUtc ?? now('UTC'))->copy()->setTimezone($tz)->toDateString();
        $settings = $this->workflowService->getOrCreateSettings($brand);
        $roles = $settings->reminder_roles ?: ['owner', 'admin'];

        $recipients = OrganizationMember::where('organization_id', $brand->organization_id)
            ->where('is_active', true)
            ->whereIn('role', $roles)
            ->with('user')
            ->get()
            ->pluck('user')
            ->filter();

        $sent = 0;
        $url = route('approvals.index', ['brand' => $brand->id, 'batch' => $batch->id]);

        foreach ($recipients as $user) {
            $dedupeKey = implode(':', [
                $brand->organization_id,
                $brand->id,
                $user->id,
                "daily_reminder_{$window}",
                $localDate,
                "batch_{$batch->id}",
            ]);

            if (ApprovalNotificationLog::where('dedupe_key', $dedupeKey)->exists()) {
                continue;
            }

            $message = "{$brand->name} ({$batch->publishing_period_key} · {$window}): "
                . "{$pendingCount} pending review(s), {$summary['revision_requests']} revision request(s), {$summary['overdue_submissions']} overdue.";

            $ok = $this->dispatchToUser(
                brand: $brand,
                recipient: $user,
                type: "daily_reminder_{$window}",
                title: "Daily Approval Reminder · {$brand->name}",
                message: $message,
                actionUrl: $url,
                batch: $batch,
                explicitDedupeKey: $dedupeKey,
                localDate: $localDate
            );

            if ($ok) {
                $sent++;
            }
        }

        return $sent;
    }

    public function dispatchToUser(
        Brand $brand,
        User $recipient,
        string $type,
        string $title,
        string $message,
        ?string $actionUrl = null,
        ?ApprovalSubmission $submission = null,
        ?ContentBatch $batch = null,
        ?string $explicitDedupeKey = null,
        ?string $localDate = null
    ): bool {
        $tz = $brand->timezone ?: 'UTC';
        $dateStr = $localDate ?? now('UTC')->setTimezone($tz)->toDateString();
        $settings = $this->workflowService->getOrCreateSettings($brand);
        $enabledChannels = $settings->enabled_channels ?: ['in_app', 'email'];

        $dedupeKey = $explicitDedupeKey ?? implode(':', [
            $brand->organization_id,
            $brand->id,
            $recipient->id,
            $type,
            $dateStr,
            $submission ? "sub_{$submission->id}" : ($batch ? "batch_{$batch->id}" : 'general'),
            now()->format('Hisv'),
        ]);

        $via = [];
        if (in_array('in_app', $enabledChannels, true)) {
            $via[] = 'database';
        }
        if (in_array('email', $enabledChannels, true) && $recipient->email) {
            $via[] = 'mail';
        }

        $status = 'sent';
        $error = null;

        try {
            if (! empty($via)) {
                $recipient->notify(new ApprovalNotification(
                    eventKey: $type,
                    title: $title,
                    message: $message,
                    brandId: $brand->id,
                    actionUrl: $actionUrl,
                    channels: $via
                ));
            }

            if (in_array('whatsapp', $enabledChannels, true) && $settings->whatsapp_recipient && $this->whatsAppChannel->isConfigured()) {
                $this->whatsAppChannel->send($settings->whatsapp_recipient, "{$title}\n{$message}");
            }
        } catch (Throwable $e) {
            // Notification failures must never corrupt approval decisions
            $status = 'failed';
            $error = $e->getMessage();
        }

        ApprovalNotificationLog::create([
            'organization_id' => $brand->organization_id,
            'brand_id' => $brand->id,
            'recipient_user_id' => $recipient->id,
            'recipient_address' => $recipient->email,
            'channel' => implode(',', $via ?: ['none']),
            'notification_type' => $type,
            'approval_submission_id' => $submission?->id,
            'content_batch_id' => $batch?->id,
            'local_date' => $dateStr,
            'dedupe_key' => $dedupeKey,
            'status' => $status,
            'error_message' => $error,
            'sent_at' => $status === 'sent' ? now() : null,
        ]);

        return $status === 'sent';
    }

    /**
     * @return Collection<int, User>
     */
    protected function brandManagers(Brand $brand): Collection
    {
        return OrganizationMember::where('organization_id', $brand->organization_id)
            ->where('is_active', true)
            ->whereIn('role', ['owner', 'admin'])
            ->with('user')
            ->get()
            ->pluck('user')
            ->filter();
    }
}
