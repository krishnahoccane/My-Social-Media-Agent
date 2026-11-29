<?php

namespace App\Services\Research;

use App\Enums\TrendCategory;
use App\Enums\TrendStatus;
use App\Models\Brand;
use App\Models\BrandTrend;
use App\Models\ResearchSource;
use App\Models\ResearchTask;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TrendDiscoveryService
{
    public function __construct(
        protected ResearchOrchestrator $orchestrator,
        protected ResearchScoringService $scoringService
    ) {}

    /**
     * @return array{task: ResearchTask, trends: list<BrandTrend>}
     */
    public function discover(
        Brand $brand,
        TrendCategory $category,
        ?string $customTopic = null,
        ?User $actor = null
    ): array {
        $topic = $customTopic ?: ($brand->industry ?: $brand->name);
        $query = trim("{$topic} {$category->label()} social media marketing trends " . date('Y'));

        $task = $this->orchestrator->createTask(
            $brand,
            'trends',
            "Trend Discovery: {$category->label()}",
            $query,
            $category->value,
            $actor
        );

        $prompt = "Identify up to 5 actionable {$category->label()} trends for {$brand->name} ({$topic}). "
            . 'Return JSON with keys: executive_summary (string), trends (array of objects with title, description, status [emerging|growing|established|declining|needs_verification], related_keywords, related_hashtags, relevance_score [0-100], confidence_score [0-100], ai_explanation, suggested_opportunities).';

        $schema = [
            'type' => 'OBJECT',
            'properties' => [
                'executive_summary' => ['type' => 'STRING'],
                'trends' => [
                    'type' => 'ARRAY',
                    'items' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'title' => ['type' => 'STRING'],
                            'description' => ['type' => 'STRING'],
                            'status' => ['type' => 'STRING'],
                            'related_keywords' => ['type' => 'ARRAY', 'items' => ['type' => 'STRING']],
                            'related_hashtags' => ['type' => 'ARRAY', 'items' => ['type' => 'STRING']],
                            'relevance_score' => ['type' => 'NUMBER'],
                            'confidence_score' => ['type' => 'NUMBER'],
                            'ai_explanation' => ['type' => 'STRING'],
                            'suggested_opportunities' => ['type' => 'ARRAY', 'items' => ['type' => 'STRING']],
                        ],
                    ],
                ],
            ],
        ];

        $execution = $this->orchestrator->executeTask($task, $prompt, $schema);
        $rawTrends = $execution['analysis']['trends'] ?? [];
        $sources = $execution['sources'];
        $sourceRefs = array_map(static fn (ResearchSource $s): array => [
            'id' => $s->id,
            'title' => $s->title,
            'url' => $s->canonical_url,
            'domain' => $s->domain,
        ], $sources);

        $created = DB::transaction(function () use ($brand, $category, $task, $rawTrends, $sources, $sourceRefs): array {
            $trends = [];
            foreach ($rawTrends as $item) {
                $scores = $this->scoringService->scoreTrend($brand, $item, count($sources));
                $status = TrendStatus::tryFrom((string) ($item['status'] ?? 'emerging')) ?? TrendStatus::Emerging;

                $trends[] = BrandTrend::create([
                    'organization_id' => $brand->organization_id,
                    'brand_id' => $brand->id,
                    'research_task_id' => $task->id,
                    'title' => mb_substr((string) ($item['title'] ?? 'Untitled Trend'), 0, 250),
                    'description' => (string) ($item['description'] ?? ''),
                    'category' => $category->value,
                    'related_keywords' => $item['related_keywords'] ?? [],
                    'related_hashtags' => $item['related_hashtags'] ?? [],
                    'industry' => $brand->industry,
                    'source_references' => $sourceRefs,
                    'first_discovered_at' => now(),
                    'last_verified_at' => count($sources) > 0 ? now() : null,
                    'status' => $status->value,
                    'relevance_score' => $scores['relevance_score'],
                    'confidence_score' => $scores['confidence_score'],
                    'opportunity_score' => $scores['opportunity_score'],
                    'scoring_methodology' => $scores['methodology'],
                    'ai_explanation' => $item['ai_explanation'] ?? null,
                    'suggested_opportunities' => $item['suggested_opportunities'] ?? [],
                ]);
            }

            return $trends;
        });

        return [
            'task' => $execution['task'],
            'trends' => $created,
        ];
    }

    public function toggleSave(BrandTrend $trend): BrandTrend
    {
        $trend->update(['is_saved' => ! $trend->is_saved]);

        return $trend->refresh();
    }

    public function archive(BrandTrend $trend): BrandTrend
    {
        $trend->update(['is_archived' => true]);

        return $trend->refresh();
    }

    public function markIrrelevant(BrandTrend $trend): BrandTrend
    {
        $trend->update(['is_irrelevant' => true, 'is_archived' => true]);

        return $trend->refresh();
    }

    public function updateNotes(BrandTrend $trend, ?string $notes): BrandTrend
    {
        $trend->update(['internal_notes' => $notes]);

        return $trend->refresh();
    }
}
