<?php

namespace App\Models;

use App\Enums\ContentBatchStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ContentBatch extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'organization_id',
        'brand_id',
        'batch_number',
        'publishing_period_key',
        'timezone',
        'preparation_starts_at',
        'preparation_ends_at',
        'initial_approval_starts_at',
        'initial_approval_ends_at',
        'finalization_starts_at',
        'finalization_ends_at',
        'publishing_starts_at',
        'publishing_ends_at',
        'target_post_count',
        'status',
        'drive_folder_id',
    ];

    protected function casts(): array
    {
        return [
            'batch_number' => 'integer',
            'target_post_count' => 'integer',
            'status' => ContentBatchStatus::class,
            'preparation_starts_at' => 'date',
            'preparation_ends_at' => 'date',
            'initial_approval_starts_at' => 'date',
            'initial_approval_ends_at' => 'date',
            'finalization_starts_at' => 'date',
            'finalization_ends_at' => 'date',
            'publishing_starts_at' => 'date',
            'publishing_ends_at' => 'date',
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

    public function completionPercentage(): int
    {
        $target = max(1, $this->target_post_count);
        $count = $this->entries()->where('planning_status', '!=', 'archived')->count();

        return (int) min(100, round(($count / $target) * 100));
    }
}
