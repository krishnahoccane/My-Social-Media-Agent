<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ApprovalComment extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'approval_submission_id',
        'approval_submission_snapshot_id',
        'parent_id',
        'organization_id',
        'brand_id',
        'visibility',
        'element_type',
        'element_reference_id',
        'body',
        'author_user_id',
        'author_client_name',
        'author_client_email',
        'is_resolved',
        'resolved_by_user_id',
        'resolved_at',
        'edited_at',
    ];

    protected function casts(): array
    {
        return [
            'is_resolved' => 'boolean',
            'resolved_at' => 'datetime',
            'edited_at' => 'datetime',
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

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_user_id');
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by_user_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('created_at');
    }

    public function mentions(): HasMany
    {
        return $this->hasMany(ApprovalCommentMention::class);
    }

    public function authorDisplayName(): string
    {
        return $this->author?->name ?? $this->author_client_name ?? 'Reviewer';
    }
}
