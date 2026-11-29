<?php

namespace App\Models;

use App\Enums\CompetitorCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class BrandCompetitor extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'organization_id',
        'brand_id',
        'created_by_user_id',
        'name',
        'website',
        'industry',
        'description',
        'target_market',
        'social_profiles',
        'category',
        'notes',
        'monitoring_status',
        'last_researched_at',
    ];

    protected function casts(): array
    {
        return [
            'category' => CompetitorCategory::class,
            'social_profiles' => 'array',
            'last_researched_at' => 'datetime',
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

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function snapshots(): HasMany
    {
        return $this->hasMany(CompetitorResearchSnapshot::class)->latest('researched_at');
    }
}
