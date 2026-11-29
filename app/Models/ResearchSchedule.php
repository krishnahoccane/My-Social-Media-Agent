<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResearchSchedule extends Model
{
    protected $fillable = [
        'organization_id',
        'brand_id',
        'is_enabled',
        'daily_research_time',
        'weekly_report_day',
        'weekly_report_time',
        'research_categories',
        'industry_keywords',
        'geographic_scope',
        'notify_on_daily',
        'notify_on_weekly',
        'notify_on_competitor',
        'notify_on_failure',
        'last_daily_run_at',
        'last_weekly_run_at',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'research_categories' => 'array',
            'industry_keywords' => 'array',
            'notify_on_daily' => 'boolean',
            'notify_on_weekly' => 'boolean',
            'notify_on_competitor' => 'boolean',
            'notify_on_failure' => 'boolean',
            'last_daily_run_at' => 'datetime',
            'last_weekly_run_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }
}
