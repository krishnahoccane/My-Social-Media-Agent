<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class ApprovalSubmissionSnapshot extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'approval_submission_id',
        'organization_id',
        'brand_id',
        'version_number',
        'title',
        'platform',
        'content_format',
        'planned_publish_date',
        'headline',
        'hook',
        'caption',
        'cta',
        'hashtags',
        'brief_snapshot',
        'assets_snapshot',
        'carousel_snapshot',
        'storyboard_snapshot',
        'metadata',
        'created_by_user_id',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'version_number' => 'integer',
            'hashtags' => 'array',
            'brief_snapshot' => 'array',
            'assets_snapshot' => 'array',
            'carousel_snapshot' => 'array',
            'storyboard_snapshot' => 'array',
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Approval submission snapshots are immutable and cannot be modified.');
        });

        static::deleting(function (): void {
            throw new LogicException('Approval submission snapshots are immutable and cannot be deleted.');
        });
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(ApprovalSubmission::class, 'approval_submission_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}
