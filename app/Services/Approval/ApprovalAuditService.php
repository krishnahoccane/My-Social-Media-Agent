<?php

namespace App\Services\Approval;

use App\Models\ApprovalActivityLog;
use App\Models\ApprovalSubmission;
use App\Models\User;

class ApprovalAuditService
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function log(
        ApprovalSubmission $submission,
        string $action,
        string $description,
        ?User $actor = null,
        ?string $actorLabel = null,
        array $metadata = []
    ): ApprovalActivityLog {
        return ApprovalActivityLog::create([
            'approval_submission_id' => $submission->id,
            'organization_id' => $submission->organization_id,
            'brand_id' => $submission->brand_id,
            'action' => $action,
            'description' => $description,
            'metadata' => $metadata ?: null,
            'actor_user_id' => $actor?->id,
            'actor_label' => $actorLabel ?? $actor?->name ?? 'System',
            'created_at' => now(),
        ]);
    }
}
