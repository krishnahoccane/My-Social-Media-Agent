<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiAgentSetting extends Model
{
    protected $fillable = [
        'organization_id',
        'brand_id',
        'agent_key',
        'system_instructions',
        'temperature',
        'max_history_messages',
        'max_memories',
        'require_confirmation_for_sensitive_actions',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'temperature' => 'decimal:2',
            'max_history_messages' => 'integer',
            'max_memories' => 'integer',
            'require_confirmation_for_sensitive_actions' => 'boolean',
            'is_active' => 'boolean',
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
