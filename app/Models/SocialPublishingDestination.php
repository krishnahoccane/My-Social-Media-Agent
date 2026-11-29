<?php

namespace App\Models;

use App\Enums\PublishingDestinationStatus;
use App\Enums\SocialPlatform;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SocialPublishingDestination extends Model
{
    protected $fillable = [
        'social_publishing_job_id',
        'organization_id',
        'brand_id',
        'social_account_id',
        'platform',
        'idempotency_key',
        'status',
        'payload_json',
        'media_references',
        'timezone',
        'scheduled_at_utc',
        'remote_container_id',
        'platform_post_id',
        'platform_permalink',
        'published_at',
        'retry_count',
        'last_error_category',
        'last_error',
    ];

    protected function casts(): array
    {
        return [
            'platform' => SocialPlatform::class,
            'status' => PublishingDestinationStatus::class,
            'payload_json' => 'array',
            'media_references' => 'array',
            'scheduled_at_utc' => 'datetime',
            'published_at' => 'datetime',
            'retry_count' => 'integer',
        ];
    }

    public function scopeForOrganization(Builder $query, int|Organization $organization): Builder
    {
        $id = $organization instanceof Organization ? $organization->id : $organization;

        return $query->where('organization_id', $id);
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(SocialPublishingJob::class, 'social_publishing_job_id');
    }

    public function socialAccount(): BelongsTo
    {
        return $this->belongsTo(SocialAccount::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(SocialPublishingAttempt::class)->orderBy('attempt_number');
    }

    public function media(): HasMany
    {
        return $this->hasMany(SocialPublishingMedia::class);
    }
}
