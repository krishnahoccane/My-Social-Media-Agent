<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class SocialPublishingAttempt extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'social_publishing_destination_id',
        'organization_id',
        'brand_id',
        'attempt_number',
        'correlation_id',
        'started_at',
        'completed_at',
        'duration_ms',
        'status',
        'http_status',
        'error_category',
        'retry_decision',
        'sanitized_response',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'attempt_number' => 'integer',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'duration_ms' => 'integer',
            'http_status' => 'integer',
            'sanitized_response' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Publishing attempt logs are immutable.');
        });

        static::deleting(function (): void {
            throw new LogicException('Publishing attempt logs cannot be deleted.');
        });
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(SocialPublishingDestination::class, 'social_publishing_destination_id');
    }
}
