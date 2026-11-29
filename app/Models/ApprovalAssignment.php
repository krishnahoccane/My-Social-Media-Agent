<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalAssignment extends Model
{
    protected $fillable = [
        'approval_submission_id',
        'approval_workflow_stage_id',
        'organization_id',
        'brand_id',
        'stage_order',
        'stage_name',
        'execution_mode',
        'approval_rule',
        'is_client_stage',
        'reviewer_user_id',
        'reviewer_role',
        'status',
        'due_at',
        'responded_at',
    ];

    protected function casts(): array
    {
        return [
            'stage_order' => 'integer',
            'is_client_stage' => 'boolean',
            'due_at' => 'datetime',
            'responded_at' => 'datetime',
        ];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(ApprovalSubmission::class, 'approval_submission_id');
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(ApprovalWorkflowStage::class, 'approval_workflow_stage_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_user_id');
    }
}
