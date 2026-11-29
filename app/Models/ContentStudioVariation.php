<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ContentStudioVariation extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'organization_id',
        'brand_id',
        'content_studio_project_id',
        'version_number',
        'variation_type',
        'platform',
        'language',
        'headline',
        'hook',
        'primary_text',
        'supporting_text',
        'cta',
        'hashtags',
        'keywords',
        'pinned_comment',
        'thumbnail_title',
        'is_selected',
        'created_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'version_number' => 'integer',
            'hashtags' => 'array',
            'keywords' => 'array',
            'is_selected' => 'boolean',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(ContentStudioProject::class, 'content_studio_project_id');
    }
}
