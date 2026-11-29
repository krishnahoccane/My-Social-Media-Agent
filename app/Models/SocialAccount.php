<?php

namespace App\Models;

use App\Enums\ConnectionStatus;
use App\Enums\SocialPlatform;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SocialAccount extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'organization_id',
        'brand_id',
        'platform',
        'account_name',
        'handle',
        'platform_account_id',
        'profile_url',
        'avatar_url',
        'access_token',
        'refresh_token',
        'token_expires_at',
        'scopes',
        'platform_metadata',
        'status',
        'is_active',
        'publishing_enabled',
        'last_synced_at',
        'last_published_at',
        'last_error',
    ];

    protected $hidden = [
        'access_token',
        'refresh_token',
    ];

    protected function casts(): array
    {
        return [
            'platform' => SocialPlatform::class,
            'access_token' => 'encrypted',
            'refresh_token' => 'encrypted',
            'token_expires_at' => 'datetime',
            'scopes' => 'array',
            'platform_metadata' => 'array',
            'status' => ConnectionStatus::class,
            'is_active' => 'boolean',
            'publishing_enabled' => 'boolean',
            'last_synced_at' => 'datetime',
            'last_published_at' => 'datetime',
        ];
    }

    public function scopeForBrand(Builder $query, int|Brand $brand): Builder
    {
        $brandId = $brand instanceof Brand ? $brand->id : $brand;

        return $query->where('brand_id', $brandId);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function publishingDestinations(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(SocialPublishingDestination::class)->latest('id');
    }
}
