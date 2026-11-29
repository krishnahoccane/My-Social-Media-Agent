<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompetitorResearchSnapshot extends Model
{
    protected $fillable = [
        'organization_id',
        'brand_id',
        'brand_competitor_id',
        'research_task_id',
        'executive_summary',
        'competitor_overview',
        'recent_activities',
        'content_strategy_observations',
        'positioning_analysis',
        'strengths',
        'weaknesses',
        'opportunities_for_brand',
        'potential_threats',
        'sources',
        'researched_at',
    ];

    protected function casts(): array
    {
        return [
            'recent_activities' => 'array',
            'strengths' => 'array',
            'weaknesses' => 'array',
            'opportunities_for_brand' => 'array',
            'potential_threats' => 'array',
            'sources' => 'array',
            'researched_at' => 'datetime',
        ];
    }

    public function competitor(): BelongsTo
    {
        return $this->belongsTo(BrandCompetitor::class, 'brand_competitor_id');
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(ResearchTask::class, 'research_task_id');
    }
}
