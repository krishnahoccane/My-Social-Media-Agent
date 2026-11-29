<?php

namespace App\Models;

use App\Enums\ContentFormat;
use App\Enums\ContentObjective;
use App\Enums\ContentPlanningStatus;
use App\Enums\SocialPlatform;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ContentCalendarEntry extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'organization_id',
        'brand_id',
        'content_batch_id',
        'content_pillar_id',
        'social_account_id',
        'title',
        'content_idea',
        'creative_brief',
        'primary_objective',
        'secondary_objectives',
        'target_audience',
        'platform',
        'content_format',
        'planned_publish_date',
        'planned_publish_time',
        'timezone',
        'scheduled_at_utc',
        'campaign_name',
        'research_reference_ids',
        'hashtag_direction',
        'cta_direction',
        'creative_requirements',
        'strategic_reason',
        'priority',
        'planning_status',
        'revision_number',
        'created_by_user_id',
        'updated_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'primary_objective' => ContentObjective::class,
            'secondary_objectives' => 'array',
            'platform' => SocialPlatform::class,
            'content_format' => ContentFormat::class,
            'planning_status' => ContentPlanningStatus::class,
            'planned_publish_date' => 'date',
            'scheduled_at_utc' => 'datetime',
            'research_reference_ids' => 'array',
            'revision_number' => 'integer',
        ];
    }

    public function scopeForBrand(Builder $query, int|Brand $brand): Builder
    {
        $id = $brand instanceof Brand ? $brand->id : $brand;

        return $query->where('brand_id', $id);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(ContentBatch::class, 'content_batch_id');
    }

    public function pillar(): BelongsTo
    {
        return $this->belongsTo(ContentPillar::class, 'content_pillar_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(ContentCalendarEntryRevision::class)->orderByDesc('revision_number');
    }

    public function studioProjects(): HasMany
    {
        return $this->hasMany(ContentStudioProject::class);
    }

    public function approvalSubmissions(): HasMany
    {
        return $this->hasMany(ApprovalSubmission::class)->latest('id');
    }
}
