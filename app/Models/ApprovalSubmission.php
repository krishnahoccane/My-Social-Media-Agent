<?php

namespace App\Models;

use App\Enums\ApprovalStatus;
use App\Enums\ContentFormat;
use App\Enums\SocialPlatform;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class ApprovalSubmission extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'organization_id',
        'brand_id',
        'approval_workflow_id',
        'content_calendar_entry_id',
        'content_studio_project_id',
        'content_batch_id',
        'submission_number',
        'title',
        'platform',
        'content_format',
        'status',
        'current_stage_order',
        'submitted_by_user_id',
        'submitted_at',
        'due_at',
        'completed_at',
        'overdue_notified_at',
        'submission_notes',
        'parent_submission_id',
    ];

    protected function casts(): array
    {
        return [
            'platform' => SocialPlatform::class,
            'content_format' => ContentFormat::class,
            'status' => ApprovalStatus::class,
            'submission_number' => 'integer',
            'current_stage_order' => 'integer',
            'submitted_at' => 'datetime',
            'due_at' => 'datetime',
            'completed_at' => 'datetime',
            'overdue_notified_at' => 'datetime',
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

    public function workflow(): BelongsTo
    {
        return $this->belongsTo(ApprovalWorkflow::class, 'approval_workflow_id');
    }

    public function calendarEntry(): BelongsTo
    {
        return $this->belongsTo(ContentCalendarEntry::class, 'content_calendar_entry_id');
    }

    public function studioProject(): BelongsTo
    {
        return $this->belongsTo(ContentStudioProject::class, 'content_studio_project_id');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(ContentBatch::class, 'content_batch_id');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by_user_id');
    }

    public function snapshots(): HasMany
    {
        return $this->hasMany(ApprovalSubmissionSnapshot::class)->orderByDesc('version_number');
    }

    public function latestSnapshot(): HasOne
    {
        return $this->hasOne(ApprovalSubmissionSnapshot::class)->latestOfMany('version_number');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(ApprovalAssignment::class)->orderBy('stage_order');
    }

    public function decisions(): HasMany
    {
        return $this->hasMany(ApprovalDecision::class)->orderBy('decided_at');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(ApprovalComment::class)->orderBy('created_at');
    }

    public function annotations(): HasMany
    {
        return $this->hasMany(ApprovalAnnotation::class)->orderBy('created_at');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ApprovalActivityLog::class)->orderByDesc('created_at');
    }

    public function clientInvitations(): HasMany
    {
        return $this->hasMany(ClientReviewInvitation::class)->orderByDesc('id');
    }
}
