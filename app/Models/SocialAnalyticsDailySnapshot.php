<?php

namespace App\Models;

use App\Enums\SocialPlatform;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SocialAnalyticsDailySnapshot extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'organization_id',
        'brand_id',
        'social_account_id',
        'platform',
        'metric_date',
        'metric_key',
        'metric_value',
        'availability_status',
        'retrieved_at',
    ];

    protected function casts(): array
    {
        return [
            'platform' => SocialPlatform::class,
            'metric_date' => 'date',
            'metric_value' => 'float',
            'retrieved_at' => 'datetime',
        ];
    }

    public function socialAccount(): BelongsTo
    {
        return $this->belongsTo(SocialAccount::class);
    }
}
