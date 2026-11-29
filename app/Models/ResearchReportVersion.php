<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResearchReportVersion extends Model
{
    protected $fillable = [
        'research_report_id',
        'organization_id',
        'brand_id',
        'research_task_id',
        'version_number',
        'executive_summary',
        'key_findings',
        'opportunities',
        'sources',
        'confidence_assessment',
        'researched_at',
        'created_by_user_id',
        'drive_file_id',
    ];

    protected function casts(): array
    {
        return [
            'version_number' => 'integer',
            'key_findings' => 'array',
            'opportunities' => 'array',
            'sources' => 'array',
            'researched_at' => 'datetime',
        ];
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(ResearchReport::class, 'research_report_id');
    }
}
