<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalAnnotation extends Model
{
    protected $fillable = [
        'approval_submission_id',
        'approval_submission_snapshot_id',
        'approval_comment_id',
        'organization_id',
        'brand_id',
        'target_type',
        'target_reference_id',
        'x_percent',
        'y_percent',
        'width_percent',
        'height_percent',
        'note',
        'visibility',
        'author_user_id',
        'author_client_name',
        'is_resolved',
    ];

    protected function casts(): array
    {
        return [
            'x_percent' => 'float',
            'y_percent' => 'float',
            'width_percent' => 'float',
            'height_percent' => 'float',
            'is_resolved' => 'boolean',
        ];
    }

    public function scopeClientVisible(Builder $query): Builder
    {
        return $query->where('visibility', 'client_visible');
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(ApprovalSubmission::class, 'approval_submission_id');
    }

    public function comment(): BelongsTo
    {
        return $this->belongsTo(ApprovalComment::class, 'approval_comment_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_user_id');
    }
}
