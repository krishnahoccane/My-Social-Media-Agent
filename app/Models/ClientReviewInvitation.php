<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientReviewInvitation extends Model
{
    protected $fillable = [
        'organization_id',
        'brand_id',
        'approval_submission_id',
        'content_batch_id',
        'client_name',
        'client_email',
        'token_hash',
        'passcode_hash',
        'can_comment',
        'can_approve',
        'status',
        'expires_at',
        'revoked_at',
        'last_accessed_at',
        'last_access_ip',
        'invited_by_user_id',
    ];

    protected $hidden = ['token_hash', 'passcode_hash'];

    protected function casts(): array
    {
        return [
            'can_comment' => 'boolean',
            'can_approve' => 'boolean',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
            'last_accessed_at' => 'datetime',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active')
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now());
    }

    public function isUsable(): bool
    {
        return $this->status === 'active'
            && $this->revoked_at === null
            && $this->expires_at !== null
            && $this->expires_at->isFuture();
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(ApprovalSubmission::class, 'approval_submission_id');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(ContentBatch::class, 'content_batch_id');
    }

    public function invitedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by_user_id');
    }
}
