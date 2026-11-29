<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class BrandProduct extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'brand_id',
        'type',
        'name',
        'sku_or_code',
        'category',
        'short_description',
        'description',
        'price',
        'currency',
        'url',
        'key_features',
        'target_benefits',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'key_features' => 'array',
            'target_benefits' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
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
