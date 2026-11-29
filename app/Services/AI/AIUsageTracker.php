<?php

namespace App\Services\AI;

use App\Models\AiConversation;
use App\Models\AiModelSetting;
use App\Models\AiUsageLog;
use App\Models\Brand;
use App\Models\Organization;
use App\Models\User;

class AIUsageTracker
{
    public function record(
        Organization $organization,
        ?Brand $brand,
        ?User $user,
        ?AiConversation $conversation,
        string $provider,
        string $model,
        int $inputTokens,
        int $outputTokens,
        int $durationMs,
        string $status = 'success',
        ?string $errorDetails = null,
        ?AiModelSetting $modelSetting = null
    ): AiUsageLog {
        $estimatedCost = $modelSetting?->calculateEstimatedCost($inputTokens, $outputTokens);

        return AiUsageLog::create([
            'organization_id' => $organization->id,
            'brand_id' => $brand?->id,
            'user_id' => $user?->id,
            'ai_conversation_id' => $conversation?->id,
            'provider' => $provider,
            'model' => $model,
            'input_tokens' => $inputTokens,
            'output_tokens' => $outputTokens,
            'duration_ms' => $durationMs,
            'estimated_cost' => $estimatedCost,
            'status' => $status,
            'error_details' => $errorDetails,
            'created_at' => now(),
        ]);
    }
}
