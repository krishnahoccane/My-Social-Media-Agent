<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalWorkflowStage extends Model
{
    protected $fillable = [
        'approval_workflow_id',
        'stage_order',
        'name',
        'execution_mode',
        'approval_rule',
        'batch_window',
        'deadline_hours',
        'is_client_stage',
        'assigned_roles',
        'assigned_user_ids',
    ];

    protected function casts(): array
    {
        return [
            'stage_order' => 'integer',
            'deadline_hours' => 'integer',
            'is_client_stage' => 'boolean',
            'assigned_roles' => 'array',
            'assigned_user_ids' => 'array',
        ];
    }

    public function workflow(): BelongsTo
    {
        return $this->belongsTo(ApprovalWorkflow::class, 'approval_workflow_id');
    }
}
