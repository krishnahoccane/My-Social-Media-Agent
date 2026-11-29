<?php

namespace App\Services\Approval;

use App\Models\ApprovalSubmission;
use App\Models\ClientReviewInvitation;
use App\Models\ContentBatch;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use InvalidArgumentException;

class ClientReviewPortalService
{
    public function __construct(
        protected ApprovalAuditService $auditService
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     * @return array{invitation: ClientReviewInvitation, plain_token: string}
     */
    public function createInvitation(
        ApprovalSubmission $submission,
        User $invitedBy,
        array $attributes
    ): array {
        $plainToken = Str::random(64);
        $tokenHash = hash('sha256', $plainToken);

        $expiresInDays = max(1, min(30, (int) ($attributes['expires_in_days'] ?? 7)));

        $invitation = ClientReviewInvitation::create([
            'organization_id' => $submission->organization_id,
            'brand_id' => $submission->brand_id,
            'approval_submission_id' => $submission->id,
            'content_batch_id' => $submission->content_batch_id,
            'client_name' => (string) $attributes['client_name'],
            'client_email' => (string) $attributes['client_email'],
            'token_hash' => $tokenHash,
            'passcode_hash' => ! empty($attributes['passcode']) ? Hash::make((string) $attributes['passcode']) : null,
            'can_comment' => (bool) ($attributes['can_comment'] ?? true),
            'can_approve' => (bool) ($attributes['can_approve'] ?? true),
            'status' => 'active',
            'expires_at' => now()->addDays($expiresInDays),
            'invited_by_user_id' => $invitedBy->id,
        ]);

        $this->auditService->log(
            $submission,
            'client_invited',
            "Client review invitation created for {$invitation->client_name} ({$invitation->client_email}).",
            $invitedBy
        );

        return [
            'invitation' => $invitation,
            'plain_token' => $plainToken,
        ];
    }

    public function resolveValidInvitation(string $plainToken, ?string $ip = null): ?ClientReviewInvitation
    {
        if (strlen($plainToken) < 32) {
            return null;
        }

        $hash = hash('sha256', $plainToken);
        $invitation = ClientReviewInvitation::where('token_hash', $hash)
            ->with(['organization', 'brand', 'submission.latestSnapshot', 'submission.decisions'])
            ->first();

        if (! $invitation || ! $invitation->isUsable()) {
            if ($invitation && $invitation->status === 'active' && $invitation->expires_at?->isPast()) {
                $invitation->update(['status' => 'expired']);
            }

            return null;
        }

        $invitation->update([
            'last_accessed_at' => now(),
            'last_access_ip' => $ip,
        ]);

        return $invitation;
    }

    public function verifyPasscode(ClientReviewInvitation $invitation, ?string $passcode): bool
    {
        if (! $invitation->passcode_hash) {
            return true;
        }

        return $passcode !== null && Hash::check($passcode, $invitation->passcode_hash);
    }

    public function revokeInvitation(ClientReviewInvitation $invitation, User $actor): ClientReviewInvitation
    {
        $invitation->update([
            'status' => 'revoked',
            'revoked_at' => now(),
        ]);

        if ($invitation->submission) {
            $this->auditService->log(
                $invitation->submission,
                'client_invitation_revoked',
                "Client review invitation for {$invitation->client_email} revoked by {$actor->name}.",
                $actor
            );
        }

        return $invitation->refresh();
    }

    /**
     * @return array{invitation: ClientReviewInvitation, plain_token: string}
     */
    public function resendInvitation(ClientReviewInvitation $invitation, User $actor, int $expiresInDays = 7): array
    {
        if (! $invitation->submission) {
            throw new InvalidArgumentException('Invitation has no target submission.');
        }

        $this->revokeInvitation($invitation, $actor);

        return $this->createInvitation($invitation->submission, $actor, [
            'client_name' => $invitation->client_name,
            'client_email' => $invitation->client_email,
            'can_comment' => $invitation->can_comment,
            'can_approve' => $invitation->can_approve,
            'expires_in_days' => $expiresInDays,
        ]);
    }

    /**
     * @return Collection<int, ApprovalSubmission>
     */
    public function scopedSubmissions(ClientReviewInvitation $invitation): Collection
    {
        if ($invitation->approval_submission_id) {
            return ApprovalSubmission::where('id', $invitation->approval_submission_id)
                ->where('brand_id', $invitation->brand_id)
                ->with(['latestSnapshot', 'decisions'])
                ->get();
        }

        if ($invitation->content_batch_id) {
            return ApprovalSubmission::where('content_batch_id', $invitation->content_batch_id)
                ->where('brand_id', $invitation->brand_id)
                ->with(['latestSnapshot', 'decisions'])
                ->get();
        }

        return collect();
    }

    public function expireStaleInvitations(): int
    {
        return ClientReviewInvitation::where('status', 'active')
            ->where('expires_at', '<=', now())
            ->update(['status' => 'expired']);
    }
}
