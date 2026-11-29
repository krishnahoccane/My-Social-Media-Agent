<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalSetting extends Model
{
    protected $fillable = [
        'organization_id',
        'brand_id',
        'required_fields_by_format',
        'invalidate_approval_on_edit',
        'reminder_time',
        'reminder_frequency',
        'deadline_warning_hours',
        'enabled_channels',
        'reminder_roles',
        'whatsapp_recipient',
    ];

    protected function casts(): array
    {
        return [
            'required_fields_by_format' => 'array',
            'invalidate_approval_on_edit' => 'boolean',
            'deadline_warning_hours' => 'integer',
            'enabled_channels' => 'array',
            'reminder_roles' => 'array',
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
