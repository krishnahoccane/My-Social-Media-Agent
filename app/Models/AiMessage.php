<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiMessage extends Model
{
    protected $fillable = [
        'ai_conversation_id',
        'organization_id',
        'brand_id',
        'user_id',
        'role',
        'content',
        'structured_payload',
        'tool_calls',
        'tool_results',
        'input_tokens',
        'output_tokens',
        'status',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'structured_payload' => 'array',
            'tool_calls' => 'array',
            'tool_results' => 'array',
            'input_tokens' => 'integer',
            'output_tokens' => 'integer',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(AiConversation::class, 'ai_conversation_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
