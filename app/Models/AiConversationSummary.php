<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiConversationSummary extends Model
{
    protected $fillable = [
        'ai_conversation_id',
        'organization_id',
        'brand_id',
        'summary',
        'messages_covered_count',
        'last_message_id',
    ];

    protected function casts(): array
    {
        return [
            'messages_covered_count' => 'integer',
            'last_message_id' => 'integer',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(AiConversation::class, 'ai_conversation_id');
    }
}
