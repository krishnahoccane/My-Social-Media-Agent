<?php

namespace App\Models;

use App\Enums\ContentFormat;
use App\Enums\ContentObjective;
use App\Enums\SocialPlatform;
use App\Enums\StudioProjectStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class ContentStudioProject extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'organization_id',
        'brand_id',
        'content_calendar_entry_id',
        'created_by_user_id',
        'updated_by_user_id',
        'title',
        'topic',
        'platform',
        'content_format',
        'objective',
        'target_audience',
        'status',
        'current_version',
        'selected_variation_id',
        'primary_asset_id',
        'thumbnail_asset_id',
        'attached_to_calendar_at',
    ];

    protected function casts(): array
    {
        return [
            'platform' => SocialPlatform::class,
            'content_format' => ContentFormat::class,
            'objective' => ContentObjective::class,
            'status' => StudioProjectStatus::class,
            'current_version' => 'integer',
            'attached_to_calendar_at' => 'datetime',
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

    public function calendarEntry(): BelongsTo
    {
        return $this->belongsTo(ContentCalendarEntry::class, 'content_calendar_entry_id');
    }

    public function variations(): HasMany
    {
        return $this->hasMany(ContentStudioVariation::class)->orderByDesc('version_number')->orderByDesc('id');
    }

    public function brief(): HasOne
    {
        return $this->hasOne(ContentStudioBrief::class);
    }

    public function assets(): HasMany
    {
        return $this->hasMany(ContentStudioAsset::class)->latest('id');
    }

    public function carousel(): HasOne
    {
        return $this->hasOne(ContentStudioCarousel::class);
    }

    public function storyboard(): HasOne
    {
        return $this->hasOne(ContentStudioStoryboard::class);
    }

    public function approvalSubmissions(): HasMany
    {
        return $this->hasMany(ApprovalSubmission::class)->latest('id');
    }
}
