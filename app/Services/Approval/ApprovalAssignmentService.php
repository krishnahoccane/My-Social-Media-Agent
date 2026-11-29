<?php

namespace App\Services\Approval;

use App\Models\ApprovalAssignment;
use App\Models\ApprovalSubmission;
use App\Models\ApprovalWorkflow;
use App\Models\ApprovalWorkflowStage;
use App\Models\OrganizationMember;
use App\Models\User;
use Illuminate\Support\Collection;

class ApprovalAssignmentService
{
    public function materializeAssignments(ApprovalSubmission $submission, ApprovalWorkflow $workflow): void
    {
        $submission->assignments()->delete();
        $stages = $workflow->stages()->orderBy('stage_order')->get();

        foreach ($stages as $index => $stage) {
            $isInitiallyActive = $index === 0 || $stage->execution_mode === 'parallel';
            $dueAt = $stage->deadline_hours ? now()->addHours($stage->deadline_hours) : $submission->due_at;

            $reviewerIds = $this->resolveStageReviewerUserIds($submission, $stage);

            if ($stage->is_client_stage && empty($reviewerIds)) {
                ApprovalAssignment::create([
                    'approval_submission_id' => $submission->id,
                    'approval_workflow_stage_id' => $stage->id,
                    'organization_id' => $submission->organization_id,
                    'brand_id' => $submission->brand_id,
                    'stage_order' => $stage->stage_order,
                    'stage_name' => $stage->name,
                    'execution_mode' => $stage->execution_mode,
                    'approval_rule' => $stage->approval_rule,
                    'is_client_stage' => true,
                    'reviewer_user_id' => null,
                    'reviewer_role' => 'client',
                    'status' => $isInitiallyActive ? 'active' : 'pending',
                    'due_at' => $dueAt,
                ]);

                continue;
            }

            if (empty($reviewerIds)) {
                // Fallback to role-based assignment when specific users were not listed
                ApprovalAssignment::create([
                    'approval_submission_id' => $submission->id,
                    'approval_workflow_stage_id' => $stage->id,
                    'organization_id' => $submission->organization_id,
                    'brand_id' => $submission->brand_id,
                    'stage_order' => $stage->stage_order,
                    'stage_name' => $stage->name,
                    'execution_mode' => $stage->execution_mode,
                    'approval_rule' => $stage->approval_rule,
                    'is_client_stage' => $stage->is_client_stage,
                    'reviewer_user_id' => null,
                    'reviewer_role' => ($stage->assigned_roles[0] ?? 'admin'),
                    'status' => $isInitiallyActive ? 'active' : 'pending',
                    'due_at' => $dueAt,
                ]);

                continue;
            }

            foreach ($reviewerIds as $userId) {
                ApprovalAssignment::create([
                    'approval_submission_id' => $submission->id,
                    'approval_workflow_stage_id' => $stage->id,
                    'organization_id' => $submission->organization_id,
                    'brand_id' => $submission->brand_id,
                    'stage_order' => $stage->stage_order,
                    'stage_name' => $stage->name,
                    'execution_mode' => $stage->execution_mode,
                    'approval_rule' => $stage->approval_rule,
                    'is_client_stage' => $stage->is_client_stage,
                    'reviewer_user_id' => $userId,
                    'status' => $isInitiallyActive ? 'active' : 'pending',
                    'due_at' => $dueAt,
                ]);
            }
        }
    }

    /**
     * @return list<int>
     */
    public function resolveStageReviewerUserIds(ApprovalSubmission $submission, ApprovalWorkflowStage $stage): array
    {
        $ids = collect($stage->assigned_user_ids ?? [])->map(fn ($id) => (int) $id)->filter();

        $roles = (array) ($stage->assigned_roles ?? []);
        if (! empty($roles)) {
            $memberUserIds = OrganizationMember::where('organization_id', $submission->organization_id)
                ->where('is_active', true)
                ->whereIn('role', $roles)
                ->pluck('user_id');

            $ids = $ids->merge($memberUserIds);
        }

        return $ids->unique()->values()->all();
    }

    public function findActiveAssignmentForUser(ApprovalSubmission $submission, User $user): ?ApprovalAssignment
    {
        $role = $user->roleInOrganization($submission->organization)?->value;

        return $submission->assignments()
            ->where('status', 'active')
            ->where(function ($q) use ($user, $role): void {
                $q->where('reviewer_user_id', $user->id);
                if ($role) {
                    $q->orWhere(function ($rq) use ($role): void {
                        $rq->whereNull('reviewer_user_id')->where('reviewer_role', $role);
                    });
                }
            })
            ->orderBy('stage_order')
            ->first();
    }

    public function reactivateForResubmission(ApprovalSubmission $submission, string $revisionBehavior = 'restart_current_stage'): void
    {
        if ($revisionBehavior === 'restart_all_stages') {
            $submission->assignments()->update(['status' => 'pending', 'responded_at' => null]);
            $minOrder = (int) ($submission->assignments()->min('stage_order') ?? 1);
            $submission->assignments()
                ->where(function ($q) use ($minOrder): void {
                    $q->where('stage_order', $minOrder)->orWhere('execution_mode', 'parallel');
                })
                ->update(['status' => 'active']);
            $submission->update(['current_stage_order' => $minOrder]);

            return;
        }

        // Default: restart_current_stage
        $currentOrder = $submission->current_stage_order ?: 1;
        $submission->assignments()
            ->where('stage_order', '>=', $currentOrder)
            ->update(['status' => 'pending', 'responded_at' => null]);

        $submission->assignments()
            ->where('stage_order', $currentOrder)
            ->update(['status' => 'active']);
    }

    /**
     * @return Collection<int, User>
     */
    public function activeStageReviewers(ApprovalSubmission $submission): Collection
    {
        $userIds = $submission->assignments()
            ->where('status', 'active')
            ->whereNotNull('reviewer_user_id')
            ->pluck('reviewer_user_id')
            ->unique();

        return $userIds->isEmpty() ? collect() : User::whereIn('id', $userIds)->get();
    }
}
