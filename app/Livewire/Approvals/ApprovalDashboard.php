<?php

namespace App\Livewire\Approvals;

use App\Enums\ApprovalStatus;
use App\Models\ApprovalSubmission;
use App\Models\ContentBatch;
use App\Models\Organization;
use App\Services\Approval\ApprovalDeadlineService;
use App\Services\Context\TenantContext;
use Livewire\Component;

class ApprovalDashboard extends Component
{
    public Organization $organization;
    public ?int $brandId = null;
    public string $scope = 'all'; // all | pending | submitted | history
    public string $statusFilter = '';
    public string $platformFilter = '';
    public ?int $batchFilter = null;

    public function mount(TenantContext $tenantContext, string $scope = 'all'): void
    {
        $user = auth()->user();
        $organization = $tenantContext->currentOrganization($user);
        abort_if(! $organization, 404);

        $this->organization = $organization;
        $this->brandId = $tenantContext->currentBrand($user)?->id;
        $this->scope = $scope;
        $this->batchFilter = request()->integer('batch') ?: null;
    }

    public function render(ApprovalDeadlineService $deadlineService)
    {
        $base = ApprovalSubmission::forOrganization($this->organization)
            ->when($this->brandId, fn ($q) => $q->where('brand_id', $this->brandId));

        $awaitingReview = (clone $base)->whereIn('status', [
            ApprovalStatus::Submitted->value,
            ApprovalStatus::InReview->value,
            ApprovalStatus::Resubmitted->value,
        ])->count();

        $awaitingRevisions = (clone $base)->where('status', ApprovalStatus::RevisionRequested->value)->count();
        $approvedThisMonth = (clone $base)
            ->where('status', ApprovalStatus::Approved->value)
            ->whereMonth('completed_at', now()->month)
            ->whereYear('completed_at', now()->year)
            ->count();
        $rejectedThisMonth = (clone $base)
            ->where('status', ApprovalStatus::Rejected->value)
            ->whereMonth('completed_at', now()->month)
            ->whereYear('completed_at', now()->year)
            ->count();
        $overdueCount = (clone $base)
            ->whereIn('status', [
                ApprovalStatus::Submitted->value,
                ApprovalStatus::InReview->value,
                ApprovalStatus::RevisionRequested->value,
                ApprovalStatus::Resubmitted->value,
            ])
            ->whereNotNull('due_at')
            ->where('due_at', '<', now('UTC'))
            ->count();

        $query = (clone $base)
            ->with(['brand', 'submitter', 'workflow', 'batch'])
            ->when($this->scope === 'pending', fn ($q) => $q->whereIn('status', [
                ApprovalStatus::Submitted->value,
                ApprovalStatus::InReview->value,
                ApprovalStatus::Resubmitted->value,
            ]))
            ->when($this->scope === 'submitted', fn ($q) => $q->where('submitted_by_user_id', auth()->id()))
            ->when($this->scope === 'history', fn ($q) => $q->whereIn('status', [
                ApprovalStatus::Approved->value,
                ApprovalStatus::Rejected->value,
                ApprovalStatus::Withdrawn->value,
                ApprovalStatus::Expired->value,
            ]))
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->when($this->platformFilter !== '', fn ($q) => $q->where('platform', $this->platformFilter))
            ->when($this->batchFilter, fn ($q) => $q->where('content_batch_id', $this->batchFilter))
            ->latest('id');

        $batches = $this->brandId
            ? ContentBatch::where('brand_id', $this->brandId)->latest('publishing_starts_at')->limit(6)->get()
            : collect();

        $batchSummaries = $batches->map(fn (ContentBatch $b) => [
            'batch' => $b,
            'window' => $deadlineService->activeApprovalWindow($b),
            'summary' => $deadlineService->summarizeBatch($b),
        ]);

        return view('livewire.approvals.approval-dashboard', [
            'submissions' => $query->limit(50)->get(),
            'metrics' => [
                'awaiting_review' => $awaitingReview,
                'awaiting_revisions' => $awaitingRevisions,
                'approved_month' => $approvedThisMonth,
                'rejected_month' => $rejectedThisMonth,
                'overdue' => $overdueCount,
            ],
            'batchSummaries' => $batchSummaries,
        ]);
    }
}
