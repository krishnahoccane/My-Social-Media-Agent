<?php

namespace App\Services\Approval;

use App\Enums\ApprovalDecisionType;
use App\Enums\ApprovalStatus;
use App\Models\ApprovalAssignment;
use App\Models\ApprovalDecision;
use App\Models\ApprovalSubmission;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ApprovalDecisionService
{
    public function __construct(
        protected ApprovalAssignmentService $assignmentService,
        protected ApprovalAuditService $auditService
    ) {}

    public function recordInternalDecision(
        ApprovalSubmission $submission,
        User $reviewer,
        ApprovalDecisionType $decisionType,
        ?string $comment = null
    ): ApprovalDecision {
        return DB::transaction(function () use ($submission, $reviewer, $decisionType, $comment): ApprovalDecision {
            /** @var ApprovalSubmission $locked */
            $locked = ApprovalSubmission::whereKey($submission->id)->lockForUpdate()->firstOrFail();

            if (! $locked->status->isActiveReview()) {
                throw new InvalidArgumentException("Submission is in '{$locked->status->label()}' status and cannot accept decisions.");
            }

            $workflow = $locked->workflow;
            if ($workflow && ! $workflow->allow_self_approval && $locked->submitted_by_user_id === $reviewer->id) {
                throw new AuthorizationException('Self-approval is disabled for this approval workflow.');
            }

            $assignment = $this->assignmentService->findActiveAssignmentForUser($locked, $reviewer);
            if (! $assignment) {
                throw new AuthorizationException('You are not assigned to any active review stage for this submission.');
            }

            return $this->applyDecision(
                submission: $locked,
                assignment: $assignment,
                decisionType: $decisionType,
                comment: $comment,
                source: 'internal',
                user: $reviewer
            );
        });
    }

    public function recordClientDecision(
        ApprovalSubmission $submission,
        ApprovalDecisionType $decisionType,
        string $clientName,
        string $clientEmail,
        ?string $comment = null
    ): ApprovalDecision {
        return DB::transaction(function () use ($submission, $decisionType, $clientName, $clientEmail, $comment): ApprovalDecision {
            /** @var ApprovalSubmission $locked */
            $locked = ApprovalSubmission::whereKey($submission->id)->lockForUpdate()->firstOrFail();

            if (! $locked->status->isActiveReview()) {
                throw new InvalidArgumentException("Submission is in '{$locked->status->label()}' status and cannot accept client decisions.");
            }

            $assignment = $locked->assignments()
                ->where('status', 'active')
                ->where('is_client_stage', true)
                ->orderBy('stage_order')
                ->first()
                ?? $locked->assignments()->where('status', 'active')->orderBy('stage_order')->first();

            if (! $assignment) {
                throw new AuthorizationException('No active review stage is available for client decision.');
            }

            return $this->applyDecision(
                submission: $locked,
                assignment: $assignment,
                decisionType: $decisionType,
                comment: $comment,
                source: 'client_portal',
                user: null,
                clientName: $clientName,
                clientEmail: $clientEmail
            );
        });
    }

    protected function applyDecision(
        ApprovalSubmission $submission,
        ApprovalAssignment $assignment,
        ApprovalDecisionType $decisionType,
        ?string $comment,
        string $source,
        ?User $user = null,
        ?string $clientName = null,
        ?string $clientEmail = null
    ): ApprovalDecision {
        if ($decisionType === ApprovalDecisionType::RevisionRequested && trim((string) $comment) === '') {
            throw new InvalidArgumentException('An explanation comment is required when requesting revisions.');
        }

        $snapshot = $submission->latestSnapshot()->firstOrFail();

        $alreadyDecided = ApprovalDecision::where('approval_assignment_id', $assignment->id)
            ->where('approval_submission_snapshot_id', $snapshot->id)
            ->exists();

        if ($alreadyDecided) {
            throw new InvalidArgumentException('A decision has already been recorded for this assignment on the current version.');
        }

        $decision = ApprovalDecision::create([
            'approval_submission_id' => $submission->id,
            'approval_submission_snapshot_id' => $snapshot->id,
            'approval_assignment_id' => $assignment->id,
            'organization_id' => $submission->organization_id,
            'brand_id' => $submission->brand_id,
            'stage_order' => $assignment->stage_order,
            'decision' => $decisionType->value,
            'comment' => $comment,
            'decided_by_user_id' => $user?->id,
            'decided_by_client_name' => $clientName,
            'decided_by_client_email' => $clientEmail,
            'decision_source' => $source,
            'decided_at' => now(),
        ]);

        $assignment->update([
            'status' => 'completed',
            'responded_at' => now(),
        ]);

        $actorLabel = $user?->name ?? $clientName ?? 'Reviewer';

        if ($decisionType === ApprovalDecisionType::Rejected) {
            $this->transitionStatus($submission, ApprovalStatus::Rejected);
            $submission->assignments()->whereIn('status', ['pending', 'active'])->update(['status' => 'skipped']);
            $submission->update(['completed_at' => now()]);
            $this->auditService->log($submission, 'rejected', "Rejected at stage '{$assignment->stage_name}' by {$actorLabel}.", $user, $actorLabel);

            return $decision;
        }

        if ($decisionType === ApprovalDecisionType::RevisionRequested) {
            $this->transitionStatus($submission, ApprovalStatus::RevisionRequested);
            $this->auditService->log($submission, 'revision_requested', "Revisions requested at stage '{$assignment->stage_name}' by {$actorLabel}: {$comment}", $user, $actorLabel);

            return $decision;
        }

        // Decision is Approved — evaluate stage rule & workflow progression
        $this->auditService->log($submission, 'stage_approved', "Approved stage '{$assignment->stage_name}' by {$actorLabel}.", $user, $actorLabel);
        $this->evaluateStageProgression($submission, $assignment, $snapshot->id);

        return $decision;
    }

    protected function evaluateStageProgression(ApprovalSubmission $submission, ApprovalAssignment $completedAssignment, int $snapshotId): void
    {
        $stageOrder = $completedAssignment->stage_order;
        $stageAssignments = $submission->assignments()->where('stage_order', $stageOrder)->get();

        $stageComplete = match ($completedAssignment->approval_rule) {
            'any_one' => true,
            default => $stageAssignments->every(fn (ApprovalAssignment $a) => $a->status === 'completed'),
        };

        if (! $stageComplete) {
            $this->transitionStatus($submission, ApprovalStatus::InReview);

            return;
        }

        // Mark any remaining active assignments in an any_one stage as skipped
        if ($completedAssignment->approval_rule === 'any_one') {
            $submission->assignments()
                ->where('stage_order', $stageOrder)
                ->where('id', '!=', $completedAssignment->id)
                ->where('status', 'active')
                ->update(['status' => 'skipped']);
        }

        // Check if there are pending stages remaining
        $nextStageOrder = $submission->assignments()
            ->where('status', 'pending')
            ->min('stage_order');

        if ($nextStageOrder !== null) {
            $submission->assignments()
                ->where('stage_order', $nextStageOrder)
                ->where('status', 'pending')
                ->update(['status' => 'active']);

            $submission->update(['current_stage_order' => (int) $nextStageOrder]);
            $this->transitionStatus($submission, ApprovalStatus::InReview);

            return;
        }

        // Check if any parallel stage is still active
        $stillActive = $submission->assignments()->where('status', 'active')->exists();
        if ($stillActive) {
            $this->transitionStatus($submission, ApprovalStatus::InReview);

            return;
        }

        // All stages complete -> Approved (NEVER auto-publishes!)
        $this->transitionStatus($submission, ApprovalStatus::Approved);
        $submission->update(['completed_at' => now()]);
        $this->auditService->log($submission, 'approved', 'All approval stages completed. Submission approved.');
    }

    protected function transitionStatus(ApprovalSubmission $submission, ApprovalStatus $target): void
    {
        if ($submission->status === $target) {
            return;
        }

        if (! $submission->status->canTransitionTo($target)) {
            throw new InvalidArgumentException("Invalid approval status transition from {$submission->status->value} to {$target->value}.");
        }

        $submission->update(['status' => $target->value]);
    }
}
