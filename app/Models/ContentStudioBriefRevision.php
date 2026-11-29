<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContentStudioBriefRevision extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'content_studio_brief_id',
        'organization_id',
        'brand_id',
        'revision_number',
        'snapshot',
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

    public function brief(): BelongsTo
    {
        return $this->belongsTo(ContentStudioBrief::class, 'content_studio_brief_id');
    }
}
