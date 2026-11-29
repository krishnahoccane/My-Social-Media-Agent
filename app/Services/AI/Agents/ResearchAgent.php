<?php

namespace App\Services\AI\Agents;

use App\Enums\ResearchReportType;
use App\Enums\TrendCategory;
use App\Models\AiConversation;
use App\Models\Brand;
use App\Models\BrandCompetitor;
use App\Models\ResearchTask;
use App\Models\User;
use App\Services\Research\CompetitorResearchService;
use App\Services\Research\IndustryResearchService;
use App\Services\Research\ResearchOrchestrator;
use App\Services\Research\ResearchReportService;
use App\Services\Research\SeasonalOpportunityService;
use App\Services\Research\TrendDiscoveryService;

class ResearchAgent
{
    public function __construct(
        protected ResearchOrchestrator $orchestrator,
        protected TrendDiscoveryService $trendService,
        protected CompetitorResearchService $competitorService,
        protected IndustryResearchService $industryService,
        protected SeasonalOpportunityService $seasonalService,
        protected ResearchReportService $reportService
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function discoverTrends(
        Brand $brand,
        TrendCategory $category = TrendCategory::Industry,
        ?string $topic = null,
        ?User $actor = null
    ): array {
        if (! $this->orchestrator->isLiveResearchAvailable($brand)) {
            return [
                'status' => 'unavailable',
                'message' => 'Live research is unavailable because no search/AI research provider is configured.',
            ];
        }

        $result = $this->trendService->discover($brand, $category, $topic, $actor);

        return [
            'status' => $result['task']->status->value,
            'task_id' => $result['task']->id,
            'trends_discovered' => count($result['trends']),
            'trends' => array_map(static fn ($t) => [
                'id' => $t->id,
                'title' => $t->title,
                'status' => $t->status->value,
                'relevance_score' => (float) $t->relevance_score,
                'confidence_score' => (float) $t->confidence_score,
            ], $result['trends']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function researchCompetitor(Brand $brand, BrandCompetitor $competitor, ?User $actor = null): array
    {
        if ($competitor->brand_id !== $brand->id) {
            return ['error' => 'Competitor does not belong to the active brand.'];
        }

        if (! $this->orchestrator->isLiveResearchAvailable($brand)) {
            return [
                'status' => 'unavailable',
                'message' => 'Live research is unavailable because no search/AI research provider is configured.',
            ];
        }

        $snapshot = $this->competitorService->researchCompetitor($competitor, $actor);

        return [
            'status' => 'completed',
            'competitor' => $competitor->name,
            'snapshot_id' => $snapshot->id,
            'executive_summary' => $snapshot->executive_summary,
            'sources_count' => count($snapshot->sources ?? []),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function researchIndustry(Brand $brand, string $question, ?User $actor = null): array
    {
        if (! $this->orchestrator->isLiveResearchAvailable($brand)) {
            return [
                'status' => 'unavailable',
                'message' => 'Live research is unavailable because no search/AI research provider is configured.',
            ];
        }

        $report = $this->industryService->research($brand, $question, null, $actor);

        $this->reportService->createReport(
            $brand,
            ResearchReportType::Custom,
            $report->title,
            [
                'research_task_id' => $report->research_task_id,
                'executive_summary' => $report->executive_summary,
                'key_findings' => $report->key_findings ?? [],
                'opportunities' => $report->opportunities ?? [],
                'sources' => $report->sources ?? [],
                'confidence_assessment' => $report->confidence_assessment,
            ],
            $actor
        );

        return [
            'status' => 'completed',
            'report_id' => $report->id,
            'title' => $report->title,
            'executive_summary' => $report->executive_summary,
            'sources_count' => count($report->sources ?? []),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function findSeasonalOpportunities(Brand $brand, string $region = 'Global', ?User $actor = null): array
    {
        if (! $this->orchestrator->isLiveResearchAvailable($brand)) {
            return [
                'status' => 'unavailable',
                'message' => 'Live research is unavailable because no search/AI research provider is configured.',
            ];
        }

        $opportunities = $this->seasonalService->discover($brand, $region, 3, $actor);

        return [
            'status' => 'completed',
            'count' => count($opportunities),
            'opportunities' => array_map(static fn ($o) => [
                'id' => $o->id,
                'event_name' => $o->event_name,
                'starts_on' => $o->starts_on->toDateString(),
                'relevance_score' => (float) $o->relevance_score,
            ], $opportunities),
        ];
    }

    public function createDeferredResearchTask(
        Brand $brand,
        string $taskType,
        string $title,
        string $query,
        ?User $actor = null,
        ?AiConversation $conversation = null
    ): ResearchTask {
        return $this->orchestrator->createTask($brand, $taskType, $title, $query, $taskType, $actor, $conversation);
    }
}
