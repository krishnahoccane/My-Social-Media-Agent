<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ContentStudioStoryboard extends Model
{
    protected $fillable = [
        'organization_id',
        'brand_id',
        'content_studio_project_id',
        'title',
        'opening_hook',
        'full_script',
        'music_direction',
        'cta',
        'thumbnail_concept',
        'caption_suggestion',
        'hashtags',
    ];

    protected function casts(): array
    {
        return [
            'hashtags' => 'array',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(ContentStudioProject::class, 'content_studio_project_id');
    }

    public function scenes(): HasMany
    {
        return $this->hasMany(ContentStudioStoryboardScene::class)->orderBy('scene_number');
    }
}
