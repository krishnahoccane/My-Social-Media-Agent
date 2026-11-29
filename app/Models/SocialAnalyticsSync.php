<?php

namespace App\Models;

use App\Enums\SocialPlatform;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SocialAnalyticsSync extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'organization_id',
        'brand_id',
        'social_account_id',
        'platform',
        'sync_type',
        'status',
        'period_start',
        'period_end',
        'records_synced',
        'warnings_json',
        'error_message',
        'started_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'platform' => SocialPlatform::class,
            'period_start' => 'date',
            'period_end' => 'date',
            'records_synced' => 'integer',
            'warnings_json' => 'array',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function socialAccount(): BelongsTo
    {
        return $this->belongsTo(SocialAccount::class);
    }
}
