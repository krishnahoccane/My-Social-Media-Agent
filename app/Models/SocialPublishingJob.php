<?php

namespace App\Models;

use App\Enums\PublishingJobStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SocialPublishingJob extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'organization_id',
        'brand_id',
        'approval_submission_id',
        'approval_submission_snapshot_id',
        'content_calendar_entry_id',
        'created_by_user_id',
        'idempotency_key',
        'status',
        'timezone',
        'scheduled_at_utc',
        'published_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => PublishingJobStatus::class,
            'scheduled_at_utc' => 'datetime',
            'published_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function scopeForOrganization(Builder $query, int|Organization $organization): Builder
    {
        $id = $organization instanceof Organization ? $organization->id : $organization;

        return $query->where('organization_id', $id);
    }

    public function scopeForBrand(Builder $query, int|Brand $brand): Builder
    {
        $id = $brand instanceof Brand ? $brand->id : $brand;

        return $query->where('brand_id', $id);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function approvalSubmission(): BelongsTo
    {
        return $this->belongsTo(ApprovalSubmission::class);
    }

    public function snapshot(): BelongsTo
    {
        return $this->belongsTo(ApprovalSubmissionSnapshot::class, 'approval_submission_snapshot_id');
    }

    public function calendarEntry(): BelongsTo
    {
        return $this->belongsTo(ContentCalendarEntry::class, 'content_calendar_entry_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function destinations(): HasMany
    {
        return $this->hasMany(SocialPublishingDestination::class)->orderBy('id');
    }
}
