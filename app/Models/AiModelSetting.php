<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiModelSetting extends Model
{
    protected $fillable = [
        'ai_provider_id',
        'model_name',
        'display_name',
        'max_context_tokens',
        'max_output_tokens',
        'input_cost_per_1m',
        'output_cost_per_1m',
        'supports_function_calling',
        'supports_streaming',
        'supports_structured_json',
        'is_default',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'max_context_tokens' => 'integer',
            'max_output_tokens' => 'integer',
            'input_cost_per_1m' => 'decimal:6',
            'output_cost_per_1m' => 'decimal:6',
            'supports_function_calling' => 'boolean',
            'supports_streaming' => 'boolean',
            'supports_structured_json' => 'boolean',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(AiProvider::class, 'ai_provider_id');
    }

    public function calculateEstimatedCost(int $inputTokens, int $outputTokens): ?float
    {
        if ($this->input_cost_per_1m === null && $this->output_cost_per_1m === null) {
            return null;
        }

        $inputCost = ($inputTokens / 1_000_000) * (float) ($this->input_cost_per_1m ?? 0);
        $outputCost = ($outputTokens / 1_000_000) * (float) ($this->output_cost_per_1m ?? 0);

        return round($inputCost + $outputCost, 6);
    }
}
