<?php

namespace App\Services\Analytics;

use App\Models\Brand;
use App\Models\SocialAnalyticsInsight;
use App\Models\User;
use App\Services\AI\AIRequestHandler;
use App\Services\AI\BrandContextService;
use Carbon\Carbon;

class PerformanceInsightService
{
    public function __construct(
        protected SocialAnalyticsAggregationService $aggregationService,
        protected AIRequestHandler $requestHandler,
        protected BrandContextService $brandContextService
    ) {}

    public function generateInsights(
        Brand $brand,
        Carbon $start,
        Carbon $end,
        User $actor,
        string $periodType = 'weekly'
    ): SocialAnalyticsInsight {
        $organization = $brand->organization;
        $overview = $this->aggregationService->buildOverview($organization, $brand, $start, $end);
        $context = $this->brandContextService->buildContext($organization, $brand);

        $prompt = "Analyze the following ACTUAL stored social media analytics for {$brand->name} ({$start->toDateString()} to {$end->toDateString()}). "
            . "Do NOT invent missing metrics, do NOT claim causation from correlation, and explicitly flag small sample sizes or unavailable metrics.\n\n"
            . json_encode($overview, JSON_PRETTY_PRINT)
            . "\n\nReturn JSON with: summary_text (string), recommendations (array of {observation, supporting_metrics, suggested_action, confidence}), data_limitations (array of strings).";

        $schema = [
            'type' => 'OBJECT',
            'properties' => [
                'summary_text' => ['type' => 'STRING'],
                'recommendations' => [
                    'type' => 'ARRAY',
                    'items' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'observation' => ['type' => 'STRING'],
                            'supporting_metrics' => ['type' => 'STRING'],
                            'suggested_action' => ['type' => 'STRING'],
                            'confidence' => ['type' => 'STRING'],
                        ],
                    ],
                ],
                'data_limitations' => ['type' => 'ARRAY', 'items' => ['type' => 'STRING']],
            ],
        ];

        $response = $this->requestHandler->send(
            organization: $organization,
            brand: $brand,
            user: $actor,
            conversation: null,
            systemInstruction: $context['system_instruction'] . "\n\nRole: Advisory Social Performance Analyst. Never fabricate metrics.",
            messages: [['role' => 'user', 'content' => $prompt]],
            responseSchema: $schema,
            temperature: 0.3,
        );

        $data = $response->structuredData ?? [];

        return SocialAnalyticsInsight::create([
            'organization_id' => $organization->id,
            'brand_id' => $brand->id,
            'period_type' => $periodType,
            'period_start' => $start->toDateString(),
            'period_end' => $end->toDateString(),
            'summary_text' => (string) ($data['summary_text'] ?? $response->text ?? 'Advisory summary generated.'),
            'recommendations_json' => (array) ($data['recommendations'] ?? []),
            'data_limitations_json' => (array) ($data['data_limitations'] ?? []),
            'is_advisory_only' => true,
            'generated_by_user_id' => $actor->id,
        ]);
    }
}
