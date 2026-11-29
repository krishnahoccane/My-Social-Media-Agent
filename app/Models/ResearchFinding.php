<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResearchFinding extends Model
{
    protected $fillable = [
        'organization_id',
        'brand_id',
        'research_task_id',
        'finding_type',
        'title',
        'summary',
        'evidence_excerpt',
        'confidence_score',
        'relevance_score',
        'is_ai_interpretation',
        'citation_source_ids',
    ];

    protected function casts(): array
    {
        return [
            'confidence_score' => 'decimal:2',
            'relevance_score' => 'decimal:2',
            'is_ai_interpretation' => 'boolean',
            'citation_source_ids' => 'array',
        ];
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(ResearchTask::class, 'research_task_id');
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }
}
