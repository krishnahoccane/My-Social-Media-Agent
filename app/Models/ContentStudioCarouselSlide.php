<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContentStudioCarouselSlide extends Model
{
    protected $fillable = [
        'content_studio_carousel_id',
        'organization_id',
        'brand_id',
        'slide_number',
        'headline',
        'body_copy',
        'supporting_text',
        'cta',
        'image_prompt',
        'asset_id',
        'alt_text',
        'revision_number',
        'previous_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'slide_number' => 'integer',
            'revision_number' => 'integer',
            'previous_snapshot' => 'array',
        ];
    }

    public function carousel(): BelongsTo
    {
        return $this->belongsTo(ContentStudioCarousel::class, 'content_studio_carousel_id');
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(ContentStudioAsset::class, 'asset_id');
    }
}
