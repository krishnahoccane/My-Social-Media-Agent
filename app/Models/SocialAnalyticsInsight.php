<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SocialAnalyticsInsight extends Model
{
    protected $fillable = [
        'organization_id',
        'brand_id',
        'period_type',
        'period_start',
        'period_end',
        'summary_text',
        'recommendations_json',
        'data_limitations_json',
        'is_advisory_only',
        'generated_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'recommendations_json' => 'array',
            'data_limitations_json' => 'array',
            'is_advisory_only' => 'boolean',
        ];
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }
}
