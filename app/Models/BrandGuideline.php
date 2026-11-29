<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class BrandGuideline extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'brand_id',
        'category',
        'title',
        'content',
        'do_rules',
        'dont_rules',
        'examples',
        'priority',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'do_rules' => 'array',
            'dont_rules' => 'array',
            'examples' => 'array',
            'priority' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function scopeForBrand(Builder $query, int|Brand $brand): Builder
    {
        $brandId = $brand instanceof Brand ? $brand->id : $brand;

        return $query->where('brand_id', $brandId);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }
}
