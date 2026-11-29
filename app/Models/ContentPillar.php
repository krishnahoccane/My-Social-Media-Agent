<?php

namespace App\Models;

use App\Enums\ContentObjective;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ContentPillar extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'organization_id',
        'brand_id',
        'name',
        'description',
        'objective',
        'target_audience',
        'preferred_platforms',
        'recommended_formats',
        'target_percentage',
        'priority',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'objective' => ContentObjective::class,
            'preferred_platforms' => 'array',
            'recommended_formats' => 'array',
            'target_percentage' => 'integer',
            'priority' => 'integer',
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

    public function entries(): HasMany
    {
        return $this->hasMany(ContentCalendarEntry::class);
    }
}
