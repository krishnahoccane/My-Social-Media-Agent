<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContentStudioStoryboardScene extends Model
{
    protected $fillable = [
        'content_studio_storyboard_id',
        'organization_id',
        'brand_id',
        'scene_number',
        'duration_seconds',
        'visual_description',
        'camera_direction',
        'voiceover',
        'on_screen_text',
        'transition',
        'required_assets',
        'asset_id',
    ];

    protected function casts(): array
    {
        return [
            'scene_number' => 'integer',
            'duration_seconds' => 'integer',
        ];
    }

    public function storyboard(): BelongsTo
    {
        return $this->belongsTo(ContentStudioStoryboard::class, 'content_studio_storyboard_id');
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(ContentStudioAsset::class, 'asset_id');
    }
}
