<?php

namespace App\Services\Approval;

use App\Enums\ApprovalStatus;
use App\Models\ApprovalSubmission;
use App\Models\Brand;
use App\Models\ContentBatch;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class ApprovalDeadlineService
{
    /**
     * Determine whether the brand's local date falls inside the batch's initial approval or finalization window.
     */
    public function activeApprovalWindow(ContentBatch $batch, ?Carbon $nowUtc = null): ?string
    {
        $tz = $batch->timezone ?: ($batch->brand?->timezone ?: 'UTC');
        $localDate = ($nowUtc ?? now('UTC'))->copy()->setTimezone($tz)->toDateString();

        if ($localDate >= $batch->initial_approval_starts_at->toDateString()
            && $localDate <= $batch->initial_approval_ends_at->toDateString()) {
            return 'initial_approval';
        }

        if ($localDate >= $batch->finalization_starts_at->toDateString()
            && $localDate <= $batch->finalization_ends_at->toDateString()) {
            return 'finalization';
        }

        return null;
    }

    /**
     * Compute batch-level approval metrics without hiding unresolved entries.
     *
     * @return array<string, int|float>
     */
    public function summarizeBatch(ContentBatch $batch): array
    {
        $totalEntries = $batch->entries()->count();
        $submissions = ApprovalSubmission::where('content_batch_id', $batch->id)->get();

        $active = $submissions->filter(fn (ApprovalSubmission $s) => $s->status->isActiveReview());
        $revisionRequested = $submissions->where('status', ApprovalStatus::RevisionRequested)->count();
        $approved = $submissions->where('status', ApprovalStatus::Approved)->count();
        $rejected = $submissions->where('status', ApprovalStatus::Rejected)->count();
        $overdue = $submissions->filter(fn (ApprovalSubmission $s) => $this->isOverdue($s))->count();

        $pendingInitial = $active->where('current_stage_order', 1)->count();
        $pendingFinal = $active->where('current_stage_order', '>', 1)->count();
        $completionPct = $totalEntries > 0 ? round(($approved / $totalEntries) * 100, 1) : 0.0;

        return [
            'total_entries' => $totalEntries,
            'submitted_entries' => $submissions->count(),
            'upcoming_entries' => max(0, $totalEntries - $submissions->count()),
            'pending_initial_approvals' => $pendingInitial,
            'revision_requests' => $revisionRequested,
            'pending_final_approvals' => $pendingFinal,
            'overdue_submissions' => $overdue,
            'approved_submissions' => $approved,
            'rejected_submissions' => $rejected,
            'completion_percentage' => $completionPct,
        ];
    }

    public function isOverdue(ApprovalSubmission $submission, ?Carbon $nowUtc = null): bool
    {
        if ($submission->status->isTerminal()) {
            return false;
        }

        if (! $submission->due_at) {
            return false;
        }

        return $submission->due_at->lt($nowUtc ?? now('UTC'));
    }

    /**
     * Flag overdue submissions without ever auto-approving or auto-rejecting.
     *
     * @return Collection<int, ApprovalSubmission>
     */
    public function detectOverdueSubmissions(?Brand $brand = null): Collection
    {
        return ApprovalSubmission::query()
            ->when($brand, fn ($q) => $q->where('brand_id', $brand->id))
            ->whereIn('status', [
                ApprovalStatus::Submitted->value,
                ApprovalStatus::InReview->value,
                ApprovalStatus::RevisionRequested->value,
                ApprovalStatus::Resubmitted->value,
            ])
            ->whereNotNull('due_at')
            ->where('due_at', '<', now('UTC'))
            ->whereNull('overdue_notified_at')
            ->get();
    }
}
