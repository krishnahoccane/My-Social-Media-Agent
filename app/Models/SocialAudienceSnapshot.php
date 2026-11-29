<?php

namespace App\Models;

use App\Enums\SocialPlatform;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SocialAudienceSnapshot extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'organization_id',
        'brand_id',
        'social_account_id',
        'platform',
        'snapshot_date',
        'followers_count',
        'net_change',
        'demographics_json',
        'demographics_status',
        'retrieved_at',
    ];

    protected function casts(): array
    {
        return [
            'platform' => SocialPlatform::class,
            'snapshot_date' => 'date',
            'followers_count' => 'integer',
            'net_change' => 'integer',
            'demographics_json' => 'array',
            'retrieved_at' => 'datetime',
        ];
    }

    public function socialAccount(): BelongsTo
    {
        return $this->belongsTo(SocialAccount::class);
    }
}
