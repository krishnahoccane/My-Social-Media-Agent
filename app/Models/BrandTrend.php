<?php

namespace App\Models;

use App\Enums\TrendCategory;
use App\Enums\TrendStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class BrandTrend extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'organization_id',
        'brand_id',
        'research_task_id',
        'title',
        'description',
        'category',
        'related_keywords',
        'related_hashtags',
        'industry',
        'source_references',
        'first_discovered_at',
        'last_verified_at',
        'status',
        'relevance_score',
        'confidence_score',
        'opportunity_score',
        'scoring_methodology',
        'ai_explanation',
        'suggested_opportunities',
        'is_saved',
        'is_archived',
        'is_irrelevant',
        'internal_notes',
    ];

    protected function casts(): array
    {
        return [
            'category' => TrendCategory::class,
            'status' => TrendStatus::class,
            'related_keywords' => 'array',
            'related_hashtags' => 'array',
            'source_references' => 'array',
            'suggested_opportunities' => 'array',
            'first_discovered_at' => 'datetime',
            'last_verified_at' => 'datetime',
            'relevance_score' => 'decimal:2',
            'confidence_score' => 'decimal:2',
            'opportunity_score' => 'decimal:2',
            'is_saved' => 'boolean',
            'is_archived' => 'boolean',
            'is_irrelevant' => 'boolean',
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

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function researchTask(): BelongsTo
    {
        return $this->belongsTo(ResearchTask::class);
    }
}
