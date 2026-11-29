<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BrandContentStrategy extends Model
{
    protected $fillable = [
        'organization_id',
        'brand_id',
        'positioning',
        'primary_objectives',
        'secondary_objectives',
        'audience_segments',
        'communication_style',
        'marketing_channels',
        'competitor_positioning',
        'content_frequency',
        'platform_priorities',
        'use_percentage_allocation',
        'updated_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'primary_objectives' => 'array',
            'secondary_objectives' => 'array',
            'audience_segments' => 'array',
            'marketing_channels' => 'array',
            'content_frequency' => 'array',
            'platform_priorities' => 'array',
            'use_percentage_allocation' => 'boolean',
        ];
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
