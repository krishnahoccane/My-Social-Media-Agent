<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SeasonalOpportunity extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'organization_id',
        'brand_id',
        'research_task_id',
        'created_by_user_id',
        'event_name',
        'starts_on',
        'ends_on',
        'country_or_region',
        'industry_relevance',
        'relevance_score',
        'recommended_prep_days',
        'marketing_opportunity',
        'supporting_sources',
        'verification_status',
        'is_custom',
        'is_recurring',
    ];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'relevance_score' => 'decimal:2',
            'recommended_prep_days' => 'integer',
            'supporting_sources' => 'array',
            'is_custom' => 'boolean',
            'is_recurring' => 'boolean',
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
}
