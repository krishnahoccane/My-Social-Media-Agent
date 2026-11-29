<?php

namespace App\Models;

use App\Enums\SocialPlatform;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContentPlatformSchedule extends Model
{
    protected $fillable = [
        'organization_id',
        'brand_id',
        'platform',
        'timezone',
        'preferred_days',
        'preferred_times',
        'posts_per_week',
        'max_posts_per_day',
        'min_gap_hours',
        'allow_weekends',
        'preferred_formats',
        'notify_batch_reminders',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'platform' => SocialPlatform::class,
            'preferred_days' => 'array',
            'preferred_times' => 'array',
            'posts_per_week' => 'integer',
            'max_posts_per_day' => 'integer',
            'min_gap_hours' => 'integer',
            'allow_weekends' => 'boolean',
            'preferred_formats' => 'array',
            'notify_batch_reminders' => 'boolean',
            'is_active' => 'boolean',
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
