<?php

namespace App\Services\Research;

use App\Models\Brand;

class ResearchScoringService
{
    /**
     * @param  array<string, mixed>  $rawTrend
     * @return array{relevance_score: float, confidence_score: float, opportunity_score: float, methodology: string}
     */
    public function scoreTrend(Brand $brand, array $rawTrend, int $sourceCount): array
    {
        $baseConfidence = $sourceCount >= 3 ? 82.0 : ($sourceCount >= 1 ? 68.0 : 40.0);
        $relevance = isset($rawTrend['relevance_score'])
            ? min(100.0, max(0.0, (float) $rawTrend['relevance_score']))
            : 72.0;

        $confidence = isset($rawTrend['confidence_score'])
            ? min(100.0, max(0.0, (float) $rawTrend['confidence_score']))
            : $baseConfidence;

        $opportunity = isset($rawTrend['opportunity_score'])
            ? min(100.0, max(0.0, (float) $rawTrend['opportunity_score']))
            : round(($relevance * 0.6) + ($confidence * 0.4), 2);

        return [
            'relevance_score' => round($relevance, 2),
            'confidence_score' => round($confidence, 2),
            'opportunity_score' => round($opportunity, 2),
            'methodology' => "AI assessment based on {$sourceCount} collected evidence source(s) and {$brand->name} context; not measured platform engagement.",
        ];
    }
}
