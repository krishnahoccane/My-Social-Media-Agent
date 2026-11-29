<?php

namespace App\Models;

use App\Enums\AiMemoryCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class AiMemory extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'organization_id',
        'brand_id',
        'source_conversation_id',
        'created_by_user_id',
        'category',
        'content',
        'confidence',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'category' => AiMemoryCategory::class,
            'confidence' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function scopeForBrand(Builder $query, int|Brand $brand): Builder
    {
        $brandId = $brand instanceof Brand ? $brand->id : $brand;

        return $query->where('brand_id', $brandId);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function sourceConversation(): BelongsTo
    {
        return $this->belongsTo(AiConversation::class, 'source_conversation_id');
    }
}
