<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ContentStudioAsset extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'organization_id',
        'brand_id',
        'content_studio_project_id',
        'parent_asset_id',
        'asset_type',
        'title',
        'prompt',
        'negative_prompt',
        'aspect_ratio',
        'dimensions',
        'mime_type',
        'file_size_bytes',
        'drive_file_id',
        'drive_web_view_link',
        'drive_sync_status',
        'temp_local_path',
        'status',
        'provider_used',
        'model_used',
        'is_archived',
        'created_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'file_size_bytes' => 'integer',
            'is_archived' => 'boolean',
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

    public function project(): BelongsTo
    {
        return $this->belongsTo(ContentStudioProject::class, 'content_studio_project_id');
    }

    public function parentAsset(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_asset_id');
    }
}
