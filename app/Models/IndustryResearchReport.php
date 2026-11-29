<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class IndustryResearchReport extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'organization_id',
        'brand_id',
        'research_task_id',
        'created_by_user_id',
        'title',
        'research_question',
        'industry',
        'research_period',
        'executive_summary',
        'key_findings',
        'opportunities',
        'risks',
        'sources',
        'confidence_assessment',
        'researched_at',
    ];

    protected function casts(): array
    {
        return [
            'key_findings' => 'array',
            'opportunities' => 'array',
            'risks' => 'array',
            'sources' => 'array',
            'researched_at' => 'datetime',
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

    public function task(): BelongsTo
    {
        return $this->belongsTo(ResearchTask::class, 'research_task_id');
    }
}
