<?php

namespace App\Services\Research;

use App\Enums\CompetitorCategory;
use App\Models\Brand;
use App\Models\BrandCompetitor;
use App\Models\CompetitorResearchSnapshot;
use App\Models\ResearchSource;
use App\Models\User;

class CompetitorResearchService
{
    public function __construct(
        protected ResearchOrchestrator $orchestrator
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createCompetitor(Brand $brand, array $data, ?User $actor = null): BrandCompetitor
    {
        $category = ($data['category'] ?? CompetitorCategory::Direct) instanceof CompetitorCategory
            ? $data['category']
            : CompetitorCategory::from((string) ($data['category'] ?? 'direct'));

        return BrandCompetitor::create([
            'organization_id' => $brand->organization_id,
            'brand_id' => $brand->id,
            'created_by_user_id' => $actor?->id,
            'name' => $data['name'],
            'website' => $data['website'] ?? null,
            'industry' => $data['industry'] ?? $brand->industry,
            'description' => $data['description'] ?? null,
            'target_market' => $data['target_market'] ?? null,
            'social_profiles' => $data['social_profiles'] ?? [],
            'category' => $category->value,
            'notes' => $data['notes'] ?? null,
            'monitoring_status' => $data['monitoring_status'] ?? 'active',
        ]);
    }

    public function researchCompetitor(BrandCompetitor $competitor, ?User $actor = null): CompetitorResearchSnapshot
    {
        $brand = $competitor->brand;
        $query = trim("{$competitor->name} {$competitor->website} positioning products public campaigns");

        $task = $this->orchestrator->createTask(
            $brand,
            'competitor',
            "Competitor Research: {$competitor->name}",
            $query,
            'competitor',
            $actor
        );

        $prompt = "Analyze publicly available information about competitor \"{$competitor->name}\" (Website: {$competitor->website}) in comparison to {$brand->name}. "
            . 'Do not claim private analytics. Separate observed facts from AI interpretations. '
            . 'Return JSON with keys: executive_summary, competitor_overview, recent_activities (array), content_strategy_observations, positioning_analysis, strengths (array), weaknesses (array), opportunities_for_brand (array), potential_threats (array).';

        $schema = [
            'type' => 'OBJECT',
            'properties' => [
                'executive_summary' => ['type' => 'STRING'],
                'competitor_overview' => ['type' => 'STRING'],
                'recent_activities' => ['type' => 'ARRAY', 'items' => ['type' => 'STRING']],
                'content_strategy_observations' => ['type' => 'STRING'],
                'positioning_analysis' => ['type' => 'STRING'],
                'strengths' => ['type' => 'ARRAY', 'items' => ['type' => 'STRING']],
                'weaknesses' => ['type' => 'ARRAY', 'items' => ['type' => 'STRING']],
                'opportunities_for_brand' => ['type' => 'ARRAY', 'items' => ['type' => 'STRING']],
                'potential_threats' => ['type' => 'ARRAY', 'items' => ['type' => 'STRING']],
            ],
        ];

        $execution = $this->orchestrator->executeTask($task, $prompt, $schema);
        $analysis = $execution['analysis'];
        $sources = array_map(static fn (ResearchSource $s): array => [
            'id' => $s->id,
            'title' => $s->title,
            'url' => $s->canonical_url,
            'domain' => $s->domain,
        ], $execution['sources']);

        $snapshot = CompetitorResearchSnapshot::create([
            'organization_id' => $brand->organization_id,
            'brand_id' => $brand->id,
            'brand_competitor_id' => $competitor->id,
            'research_task_id' => $execution['task']->id,
            'executive_summary' => (string) ($analysis['executive_summary'] ?? 'Competitor analysis completed.'),
            'competitor_overview' => $analysis['competitor_overview'] ?? null,
            'recent_activities' => $analysis['recent_activities'] ?? [],
            'content_strategy_observations' => $analysis['content_strategy_observations'] ?? null,
            'positioning_analysis' => $analysis['positioning_analysis'] ?? null,
            'strengths' => $analysis['strengths'] ?? [],
            'weaknesses' => $analysis['weaknesses'] ?? [],
            'opportunities_for_brand' => $analysis['opportunities_for_brand'] ?? [],
            'potential_threats' => $analysis['potential_threats'] ?? [],
            'sources' => $sources,
            'researched_at' => now(),
        ]);

        $competitor->update(['last_researched_at' => now()]);

        return $snapshot;
    }
}
