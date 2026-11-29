<?php

namespace App\Models;

use App\Enums\SocialPlatform;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SocialPostAnalytics extends Model
{
    protected $fillable = [
        'organization_id',
        'brand_id',
        'social_account_id',
        'social_publishing_destination_id',
        'content_calendar_entry_id',
        'platform',
        'platform_post_id',
        'campaign_name',
        'published_at',
        'reach',
        'impressions',
        'views',
        'engagements',
        'likes',
        'comments',
        'shares',
        'saves',
        'clicks',
        'video_views',
        'watch_time_seconds',
        'engagement_rate_by_reach',
        'engagement_rate_by_impressions',
        'calculation_version',
        'unavailable_metrics',
        'retrieved_at',
    ];

    protected function casts(): array
    {
        return [
            'platform' => SocialPlatform::class,
            'published_at' => 'datetime',
            'reach' => 'integer',
            'impressions' => 'integer',
            'views' => 'integer',
            'engagements' => 'integer',
            'likes' => 'integer',
            'comments' => 'integer',
            'shares' => 'integer',
            'saves' => 'integer',
            'clicks' => 'integer',
            'video_views' => 'integer',
            'watch_time_seconds' => 'integer',
            'engagement_rate_by_reach' => 'float',
            'engagement_rate_by_impressions' => 'float',
            'unavailable_metrics' => 'array',
            'retrieved_at' => 'datetime',
        ];
    }

    public function scopeForOrganization(Builder $query, int|Organization $organization): Builder
    {
        $id = $organization instanceof Organization ? $organization->id : $organization;

        return $query->where('organization_id', $id);
    }

    public function socialAccount(): BelongsTo
    {
        return $this->belongsTo(SocialAccount::class);
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(SocialPublishingDestination::class, 'social_publishing_destination_id');
    }

    public function calendarEntry(): BelongsTo
    {
        return $this->belongsTo(ContentCalendarEntry::class, 'content_calendar_entry_id');
    }
}
