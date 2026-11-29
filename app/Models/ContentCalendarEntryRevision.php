<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContentCalendarEntryRevision extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'content_calendar_entry_id',
        'organization_id',
        'brand_id',
        'revision_number',
        'snapshot',
        'change_summary',
        'changed_by_user_id',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'revision_number' => 'integer',
            'snapshot' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function entry(): BelongsTo
    {
        return $this->belongsTo(ContentCalendarEntry::class, 'content_calendar_entry_id');
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by_user_id');
    }
}
