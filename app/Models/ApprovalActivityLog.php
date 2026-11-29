<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class ApprovalActivityLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'approval_submission_id',
        'organization_id',
        'brand_id',
        'action',
        'description',
        'metadata',
        'actor_user_id',
        'actor_label',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Approval activity logs are immutable.');
        });

        static::deleting(function (): void {
            throw new LogicException('Approval activity logs cannot be deleted.');
        });
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(ApprovalSubmission::class, 'approval_submission_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
