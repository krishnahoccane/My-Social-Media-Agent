<?php

namespace App\Models;

use App\Enums\SocialPlatform;
use Illuminate\Database\Eloquent\Model;

class SocialPlatformWebhookEvent extends Model
{
    protected $fillable = [
        'platform',
        'event_id',
        'event_type',
        'platform_account_id',
        'payload_json',
        'status',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'platform' => SocialPlatform::class,
            'payload_json' => 'array',
            'processed_at' => 'datetime',
        ];
    }
}
