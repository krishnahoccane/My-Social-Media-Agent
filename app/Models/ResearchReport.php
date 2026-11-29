<?php

namespace App\Models;

use App\Enums\ResearchReportType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ResearchReport extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'organization_id',
        'brand_id',
        'created_by_user_id',
        'report_type',
        'title',
        'status',
        'current_version',
        'drive_file_id',
        'drive_sync_status',
        'drive_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'report_type' => ResearchReportType::class,
            'current_version' => 'integer',
            'drive_synced_at' => 'datetime',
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

    public function versions(): HasMany
    {
        return $this->hasMany(ResearchReportVersion::class)->orderByDesc('version_number');
    }

    public function latestVersion(): ?ResearchReportVersion
    {
        return $this->versions()->first();
    }
}
