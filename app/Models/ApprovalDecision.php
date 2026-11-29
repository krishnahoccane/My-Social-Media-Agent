<?php

namespace App\Models;

use App\Enums\ApprovalDecisionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class ApprovalDecision extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'approval_submission_id',
        'approval_submission_snapshot_id',
        'approval_assignment_id',
        'organization_id',
        'brand_id',
        'stage_order',
        'decision',
        'comment',
        'decided_by_user_id',
        'decided_by_client_name',
        'decided_by_client_email',
        'decision_source',
        'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'stage_order' => 'integer',
            'decision' => ApprovalDecisionType::class,
            'decided_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Approval decisions are immutable and cannot be modified.');
        });

        static::deleting(function (): void {
            throw new LogicException('Approval decisions are immutable and cannot be deleted.');
        });
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(ApprovalSubmission::class, 'approval_submission_id');
    }

    public function snapshot(): BelongsTo
    {
        return $this->belongsTo(ApprovalSubmissionSnapshot::class, 'approval_submission_snapshot_id');
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(ApprovalAssignment::class, 'approval_assignment_id');
    }

    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by_user_id');
    }
}
