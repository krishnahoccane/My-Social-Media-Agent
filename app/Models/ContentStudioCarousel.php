<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ContentStudioCarousel extends Model
{
    protected $fillable = [
        'organization_id',
        'brand_id',
        'content_studio_project_id',
        'title',
        'visual_direction',
        'aspect_ratio',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(ContentStudioProject::class, 'content_studio_project_id');
    }

    public function slides(): HasMany
    {
        return $this->hasMany(ContentStudioCarouselSlide::class)->orderBy('slide_number');
    }
}
