<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ContentStudioBrief extends Model
{
    protected $fillable = [
        'organization_id',
        'brand_id',
        'content_studio_project_id',
        'project_title',
        'campaign',
        'objective',
        'target_audience',
        'key_message',
        'creative_direction',
        'visual_mood',
        'suggested_colors',
        'image_composition',
        'subject_setting',
        'text_overlay',
        'cta',
        'output_dimensions',
        'asset_requirements',
        'ai_generation_instructions',
        'revision_number',
    ];

    protected function casts(): array
    {
        return [
            'suggested_colors' => 'array',
            'revision_number' => 'integer',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(ContentStudioProject::class, 'content_studio_project_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(ContentStudioBriefRevision::class)->orderByDesc('revision_number');
    }
}
