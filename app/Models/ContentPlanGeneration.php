<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContentPlanGeneration extends Model
{
    protected $fillable = [
        'organization_id',
        'brand_id',
        'content_batch_id',
        'created_by_user_id',
        'prompt',
        'status',
        'proposed_entries_count',
        'accepted_entries_count',
        'model_used',
        'raw_response',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'proposed_entries_count' => 'integer',
            'accepted_entries_count' => 'integer',
            'raw_response' => 'array',
        ];
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(ContentBatch::class, 'content_batch_id');
    }
}
