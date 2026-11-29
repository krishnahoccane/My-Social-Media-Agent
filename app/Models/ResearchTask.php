<?php

namespace App\Models;

use App\Enums\AiTaskStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ResearchTask extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'organization_id',
        'brand_id',
        'created_by_user_id',
        'ai_conversation_id',
        'task_type',
        'title',
        'query',
        'category',
        'status',
        'provider_used',
        'source_count',
        'result_summary',
        'metadata',
        'error_message',
        'started_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => AiTaskStatus::class,
            'source_count' => 'integer',
            'metadata' => 'array',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function scopeForOrganization(Builder $query, int|Organization $organization): Builder
    {
        $id = $organization instanceof Organization ? $organization->id : $organization;

        return $query->where('organization_id', $id);
    }

    public function scopeForBrand(Builder $query, int|Brand $brand): Builder
    {
        $id = $brand instanceof Brand ? $brand->id : $brand;

        return $query->where('brand_id', $id);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function sources(): HasMany
    {
        return $this->hasMany(ResearchSource::class);
    }

    public function findings(): HasMany
    {
        return $this->hasMany(ResearchFinding::class);
    }
}
