<?php

namespace App\Services\Research;

use App\Models\Brand;
use App\Models\ResearchSource;
use App\Models\SeasonalOpportunity;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SeasonalOpportunityService
{
    public function __construct(
        protected ResearchOrchestrator $orchestrator
    ) {}

    /**
     * @return list<SeasonalOpportunity>
     */
    public function discover(
        Brand $brand,
        string $countryOrRegion = 'Global',
        int $monthsAhead = 3,
        ?User $actor = null
    ): array {
        $industry = $brand->industry ?: 'Business';
        $query = "Upcoming festivals, industry events, and shopping seasons in {$countryOrRegion} for {$industry} next {$monthsAhead} months " . date('Y');

        $task = $this->orchestrator->createTask(
            $brand,
            'seasonal',
            "Seasonal Opportunities ({$countryOrRegion})",
            $query,
            'seasonal',
            $actor
        );

        $prompt = "Identify up to 6 upcoming seasonal occasions, festivals, or industry events in {$countryOrRegion} relevant to {$brand->name} ({$industry}). "
            . 'Only include events genuinely relevant to the brand. '
            . 'Return JSON with keys: executive_summary, opportunities (array of objects with event_name, starts_on [YYYY-MM-DD], ends_on [YYYY-MM-DD or null], country_or_region, industry_relevance, relevance_score [0-100], recommended_prep_days [integer], marketing_opportunity, is_recurring [boolean]).';

        $schema = [
            'type' => 'OBJECT',
            'properties' => [
                'executive_summary' => ['type' => 'STRING'],
                'opportunities' => [
                    'type' => 'ARRAY',
                    'items' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'event_name' => ['type' => 'STRING'],
                            'starts_on' => ['type' => 'STRING'],
                            'ends_on' => ['type' => 'STRING'],
                            'country_or_region' => ['type' => 'STRING'],
                            'industry_relevance' => ['type' => 'STRING'],
                            'relevance_score' => ['type' => 'NUMBER'],
                            'recommended_prep_days' => ['type' => 'INTEGER'],
                            'marketing_opportunity' => ['type' => 'STRING'],
                            'is_recurring' => ['type' => 'BOOLEAN'],
                        ],
                    ],
                ],
            ],
        ];

        $execution = $this->orchestrator->executeTask($task, $prompt, $schema);
        $rawItems = $execution['analysis']['opportunities'] ?? [];
        $sources = array_map(static fn (ResearchSource $s): array => [
            'id' => $s->id,
            'title' => $s->title,
            'url' => $s->canonical_url,
        ], $execution['sources']);

        return DB::transaction(function () use ($brand, $countryOrRegion, $actor, $execution, $rawItems, $sources): array {
            $created = [];
            foreach ($rawItems as $item) {
                $startsOn = ! empty($item['starts_on']) && strtotime((string) $item['starts_on'])
                    ? date('Y-m-d', strtotime((string) $item['starts_on']))
                    : now()->addDays(14)->toDateString();

                $endsOn = ! empty($item['ends_on']) && strtotime((string) $item['ends_on'])
                    ? date('Y-m-d', strtotime((string) $item['ends_on']))
                    : null;

                $created[] = SeasonalOpportunity::create([
                    'organization_id' => $brand->organization_id,
                    'brand_id' => $brand->id,
                    'research_task_id' => $execution['task']->id,
                    'created_by_user_id' => $actor?->id,
                    'event_name' => mb_substr((string) ($item['event_name'] ?? 'Seasonal Event'), 0, 250),
                    'starts_on' => $startsOn,
                    'ends_on' => $endsOn,
                    'country_or_region' => $item['country_or_region'] ?? $countryOrRegion,
                    'industry_relevance' => $item['industry_relevance'] ?? null,
                    'relevance_score' => min(100, max(0, (float) ($item['relevance_score'] ?? 70))),
                    'recommended_prep_days' => max(1, (int) ($item['recommended_prep_days'] ?? 14)),
                    'marketing_opportunity' => (string) ($item['marketing_opportunity'] ?? ''),
                    'supporting_sources' => $sources,
                    'verification_status' => count($sources) > 0 ? 'verified' : 'unverified',
                    'is_custom' => false,
                    'is_recurring' => (bool) ($item['is_recurring'] ?? false),
                ]);
            }

            return $created;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createCustom(Brand $brand, array $data, ?User $actor = null): SeasonalOpportunity
    {
        return SeasonalOpportunity::create([
            'organization_id' => $brand->organization_id,
            'brand_id' => $brand->id,
            'created_by_user_id' => $actor?->id,
            'event_name' => $data['event_name'],
            'starts_on' => $data['starts_on'],
            'ends_on' => $data['ends_on'] ?? null,
            'country_or_region' => $data['country_or_region'] ?? 'Global',
            'industry_relevance' => $data['industry_relevance'] ?? 'Custom brand event',
            'relevance_score' => $data['relevance_score'] ?? 90,
            'recommended_prep_days' => $data['recommended_prep_days'] ?? 14,
            'marketing_opportunity' => $data['marketing_opportunity'],
            'supporting_sources' => [],
            'verification_status' => 'verified',
            'is_custom' => true,
            'is_recurring' => (bool) ($data['is_recurring'] ?? false),
        ]);
    }
}
