<?php

namespace App\Services\Approval;

use App\Models\ApprovalAnnotation;
use App\Models\ApprovalComment;
use App\Models\ApprovalCommentMention;
use App\Models\ApprovalSubmission;
use App\Models\OrganizationMember;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use InvalidArgumentException;

class ApprovalCollaborationService
{
    public function __construct(
        protected ApprovalAuditService $auditService
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function addInternalComment(ApprovalSubmission $submission, User $author, array $data): ApprovalComment
    {
        $body = trim((string) ($data['body'] ?? ''));
        if ($body === '') {
            throw new InvalidArgumentException('Comment body cannot be empty.');
        }

        $rawVisibility = $data['visibility'] ?? 'internal';
        $visibility = in_array($rawVisibility, ['internal', 'client_visible'], true)
            ? $rawVisibility
            : 'internal';

        $snapshot = $submission->latestSnapshot()->first();

        $comment = ApprovalComment::create([
            'approval_submission_id' => $submission->id,
            'approval_submission_snapshot_id' => $snapshot?->id,
            'parent_id' => $data['parent_id'] ?? null,
            'organization_id' => $submission->organization_id,
            'brand_id' => $submission->brand_id,
            'visibility' => $visibility,
            'element_type' => (string) ($data['element_type'] ?? 'general'),
            'element_reference_id' => isset($data['element_reference_id']) ? (string) $data['element_reference_id'] : null,
            'body' => $body,
            'author_user_id' => $author->id,
        ]);

        $this->recordMentions($comment, $submission->organization_id, $body);
        $this->auditService->log($submission, 'comment_added', "{$author->name} added a {$visibility} comment on {$comment->element_type}.", $author);

        return $comment->load(['author', 'mentions.mentionedUser']);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addClientComment(ApprovalSubmission $submission, string $clientName, string $clientEmail, array $data): ApprovalComment
    {
        $body = trim((string) ($data['body'] ?? ''));
        if ($body === '') {
            throw new InvalidArgumentException('Comment body cannot be empty.');
        }

        $snapshot = $submission->latestSnapshot()->first();

        $comment = ApprovalComment::create([
            'approval_submission_id' => $submission->id,
            'approval_submission_snapshot_id' => $snapshot?->id,
            'parent_id' => $data['parent_id'] ?? null,
            'organization_id' => $submission->organization_id,
            'brand_id' => $submission->brand_id,
            'visibility' => 'client_visible',
            'element_type' => (string) ($data['element_type'] ?? 'general'),
            'element_reference_id' => isset($data['element_reference_id']) ? (string) $data['element_reference_id'] : null,
            'body' => $body,
            'author_client_name' => $clientName,
            'author_client_email' => $clientEmail,
        ]);

        $this->auditService->log($submission, 'client_comment_added', "Client {$clientName} added feedback.", null, $clientName);

        return $comment;
    }

    public function editComment(ApprovalComment $comment, User $editor, string $newBody): ApprovalComment
    {
        if ($comment->author_user_id !== $editor->id) {
            throw new AuthorizationException('You can only edit your own comments.');
        }

        $trimmed = trim($newBody);
        if ($trimmed === '') {
            throw new InvalidArgumentException('Comment body cannot be empty.');
        }

        $comment->update([
            'body' => $trimmed,
            'edited_at' => now(),
        ]);

        return $comment->refresh();
    }

    public function toggleResolve(ApprovalComment $comment, User $actor): ApprovalComment
    {
        $resolved = ! $comment->is_resolved;
        $comment->update([
            'is_resolved' => $resolved,
            'resolved_by_user_id' => $resolved ? $actor->id : null,
            'resolved_at' => $resolved ? now() : null,
        ]);

        return $comment->refresh();
    }

    public function softDeleteComment(ApprovalComment $comment, User $actor): void
    {
        if ($comment->author_user_id !== $actor->id) {
            $role = $actor->roleInOrganization($comment->submission->organization);
            if (! $role || ! $role->canManageOrganization()) {
                throw new AuthorizationException('You cannot delete another user\'s comment.');
            }
        }

        $comment->delete();
        $this->auditService->log($comment->submission, 'comment_deleted', "{$actor->name} deleted a comment.", $actor);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addAnnotation(ApprovalSubmission $submission, User $author, array $data): ApprovalAnnotation
    {
        $note = trim((string) ($data['note'] ?? ''));
        if ($note === '') {
            throw new InvalidArgumentException('Annotation note is required.');
        }

        $snapshot = $submission->latestSnapshot()->first();
        $rawVisibility = $data['visibility'] ?? 'internal';
        $visibility = in_array($rawVisibility, ['internal', 'client_visible'], true)
            ? $rawVisibility
            : 'internal';

        $clamp = fn ($val): ?float => is_numeric($val) ? max(0.0, min(100.0, (float) $val)) : null;

        $annotation = ApprovalAnnotation::create([
            'approval_submission_id' => $submission->id,
            'approval_submission_snapshot_id' => $snapshot?->id,
            'organization_id' => $submission->organization_id,
            'brand_id' => $submission->brand_id,
            'target_type' => (string) ($data['target_type'] ?? 'image'),
            'target_reference_id' => isset($data['target_reference_id']) ? (string) $data['target_reference_id'] : null,
            'x_percent' => $clamp($data['x_percent'] ?? null),
            'y_percent' => $clamp($data['y_percent'] ?? null),
            'width_percent' => $clamp($data['width_percent'] ?? null),
            'height_percent' => $clamp($data['height_percent'] ?? null),
            'note' => $note,
            'visibility' => $visibility,
            'author_user_id' => $author->id,
        ]);

        $this->auditService->log($submission, 'annotation_added', "{$author->name} added a {$annotation->target_type} annotation.", $author);

        return $annotation;
    }

    protected function recordMentions(ApprovalComment $comment, int $organizationId, string $body): void
    {
        if (! str_contains($body, '@')) {
            return;
        }

        $members = OrganizationMember::where('organization_id', $organizationId)
            ->where('is_active', true)
            ->with('user:id,name,email')
            ->get();

        foreach ($members as $member) {
            $user = $member->user;
            if (! $user) {
                continue;
            }

            $firstName = strtok($user->name, ' ');
            $emailPrefix = strstr($user->email, '@', true);
            $matched = ($firstName && stripos($body, '@' . $firstName) !== false)
                || ($emailPrefix && stripos($body, '@' . $emailPrefix) !== false)
                || stripos($body, '@' . $user->name) !== false;

            if ($matched) {
                ApprovalCommentMention::firstOrCreate([
                    'approval_comment_id' => $comment->id,
                    'mentioned_user_id' => $user->id,
                ], [
                    'created_at' => now(),
                ]);
            }
        }
    }
}
