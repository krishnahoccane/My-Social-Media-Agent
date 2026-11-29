<?php

namespace App\Livewire\Approvals;

use App\Enums\ApprovalDecisionType;
use App\Jobs\SendApprovalDecisionNotificationJob;
use App\Jobs\SendApprovalSubmissionNotificationJob;
use App\Models\ApprovalComment;
use App\Models\ApprovalSubmission;
use App\Models\ClientReviewInvitation;
use App\Services\Approval\ApprovalAiReviewService;
use App\Services\Approval\ApprovalCollaborationService;
use App\Services\Approval\ApprovalDecisionService;
use App\Services\Approval\ApprovalSubmissionService;
use App\Services\Approval\ClientReviewPortalService;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Throwable;

class ApprovalReviewWorkspace extends Component
{
    public ApprovalSubmission $submission;
    public ?int $selectedSnapshotId = null;

    // Decision panel
    public string $decisionComment = '';

    // Collaboration comment form
    public string $commentBody = '';
    public string $commentVisibility = 'internal';
    public string $commentElementType = 'general';
    public ?string $commentElementRef = null;
    public ?int $replyToCommentId = null;

    // Image annotation form
    public string $annotationNote = '';
    public float $annotationX = 50.0;
    public float $annotationY = 50.0;

    // Client invitation form
    public string $clientName = '';
    public string $clientEmail = '';
    public string $clientPasscode = '';
    public int $clientExpiresDays = 7;
    public ?string $lastGeneratedClientUrl = null;

    // Advisory AI review
    /** @var ?array<string, mixed> */
    public ?array $aiReviewResult = null;
    public ?string $errorMessage = null;

    public function mount(ApprovalSubmission $submission): void
    {
        Gate::authorize('view', $submission);
        $this->submission = $submission;
        $this->selectedSnapshotId = $submission->latestSnapshot()->value('id');
    }

    public function decide(string $decision, ApprovalDecisionService $decisionService): void
    {
        Gate::authorize('decide', $this->submission);
        $this->errorMessage = null;

        try {
            $type = ApprovalDecisionType::from($decision);
            $decisionService->recordInternalDecision(
                $this->submission,
                auth()->user(),
                $type,
                $this->decisionComment ?: null
            );

            SendApprovalDecisionNotificationJob::dispatch(
                $this->submission->id,
                $type->label(),
                $this->decisionComment ?: null
            );

            $this->decisionComment = '';
            $this->submission->refresh();
            $this->dispatch('toast', type: 'success', message: 'Decision recorded: ' . $type->label());
        } catch (Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function resubmit(ApprovalSubmissionService $submissionService): void
    {
        Gate::authorize('update', $this->submission);
        $this->errorMessage = null;

        try {
            $updated = $submissionService->resubmit($this->submission, auth()->user());
            SendApprovalSubmissionNotificationJob::dispatch($updated->id);
            $this->submission = $updated;
            $this->selectedSnapshotId = $updated->latestSnapshot()->value('id');
            $this->dispatch('toast', type: 'success', message: 'New snapshot resubmitted for approval.');
        } catch (Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function addComment(ApprovalCollaborationService $collaborationService): void
    {
        Gate::authorize('comment', $this->submission);
        $this->errorMessage = null;

        try {
            $collaborationService->addInternalComment($this->submission, auth()->user(), [
                'body' => $this->commentBody,
                'visibility' => $this->commentVisibility,
                'element_type' => $this->commentElementType,
                'element_reference_id' => $this->commentElementRef,
                'parent_id' => $this->replyToCommentId,
            ]);

            $this->commentBody = '';
            $this->replyToCommentId = null;
        } catch (Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function toggleResolveComment(int $commentId, ApprovalCollaborationService $collaborationService): void
    {
        Gate::authorize('comment', $this->submission);
        $comment = ApprovalComment::where('approval_submission_id', $this->submission->id)->findOrFail($commentId);
        $collaborationService->toggleResolve($comment, auth()->user());
    }

    public function addAnnotation(ApprovalCollaborationService $collaborationService): void
    {
        Gate::authorize('comment', $this->submission);
        $this->errorMessage = null;

        try {
            $collaborationService->addAnnotation($this->submission, auth()->user(), [
                'target_type' => 'image',
                'x_percent' => $this->annotationX,
                'y_percent' => $this->annotationY,
                'note' => $this->annotationNote,
                'visibility' => $this->commentVisibility,
            ]);

            $this->annotationNote = '';
        } catch (Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function createClientInvitation(ClientReviewPortalService $portalService): void
    {
        Gate::authorize('update', $this->submission);
        $this->errorMessage = null;

        $this->validate([
            'clientName' => ['required', 'string', 'max:120'],
            'clientEmail' => ['required', 'email', 'max:190'],
            'clientExpiresDays' => ['required', 'integer', 'min:1', 'max:30'],
        ]);

        $created = $portalService->createInvitation($this->submission, auth()->user(), [
            'client_name' => $this->clientName,
            'client_email' => $this->clientEmail,
            'passcode' => $this->clientPasscode ?: null,
            'expires_in_days' => $this->clientExpiresDays,
        ]);

        $this->lastGeneratedClientUrl = route('client-review.show', $created['plain_token']);
        $this->clientName = '';
        $this->clientEmail = '';
        $this->clientPasscode = '';
        $this->dispatch('toast', type: 'success', message: 'Client review invitation generated.');
    }

    public function revokeClientInvitation(int $invitationId, ClientReviewPortalService $portalService): void
    {
        Gate::authorize('update', $this->submission);
        $invitation = ClientReviewInvitation::where('approval_submission_id', $this->submission->id)->findOrFail($invitationId);
        $portalService->revokeInvitation($invitation, auth()->user());
    }

    public function runAiAdvisoryReview(ApprovalAiReviewService $aiReviewService): void
    {
        Gate::authorize('view', $this->submission);
        $this->errorMessage = null;

        try {
            $this->aiReviewResult = $aiReviewService->reviewSubmission($this->submission, auth()->user());
        } catch (Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function render()
    {
        $this->submission->load([
            'brand',
            'workflow.stages',
            'submitter',
            'calendarEntry',
            'studioProject',
            'snapshots',
            'assignments.reviewer',
            'decisions.decidedBy',
            'comments' => fn ($q) => $q->whereNull('parent_id')->with(['author', 'replies.author', 'mentions.mentionedUser']),
            'annotations.author',
            'activityLogs',
            'clientInvitations',
        ]);

        $activeSnapshot = $this->submission->snapshots->firstWhere('id', $this->selectedSnapshotId)
            ?? $this->submission->snapshots->first();

        return view('livewire.approvals.approval-review-workspace', [
            'activeSnapshot' => $activeSnapshot,
        ]);
    }
}
