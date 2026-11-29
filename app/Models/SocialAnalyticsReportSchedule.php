<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SocialAnalyticsReportSchedule extends Model
{
    protected $fillable = [
        'organization_id',
        'brand_id',
        'name',
        'frequency',
        'recipients',
        'channels',
        'timezone',
        'is_enabled',
        'last_sent_local_date',
        'last_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'recipients' => 'array',
            'channels' => 'array',
            'is_enabled' => 'boolean',
            'last_sent_local_date' => 'date',
            'last_sent_at' => 'datetime',
        ];
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }
}
