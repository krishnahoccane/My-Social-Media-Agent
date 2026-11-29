<?php

namespace App\Services\Research;

use App\Enums\AiTaskStatus;
use App\Models\AiConversation;
use App\Models\Brand;
use App\Models\ResearchSource;
use App\Models\ResearchTask;
use App\Models\User;
use App\Services\Activity\ActivityLogger;
use App\Services\Research\Contracts\ResearchProviderInterface;
use App\Services\Research\Contracts\SearchProviderInterface;
use RuntimeException;
use Throwable;

class ResearchOrchestrator
{
    public function __construct(
        protected SearchProviderInterface $searchProvider,
        protected ResearchProviderInterface $researchProvider,
        protected ResearchContextBuilder $contextBuilder,
        protected ResearchSourceCollector $sourceCollector,
        protected ResearchCitationService $citationService,
        protected ActivityLogger $activityLogger
    ) {}

    public function isLiveResearchAvailable(Brand $brand): bool
    {
        return $this->searchProvider->isConfigured($brand->organization_id)
            && $this->researchProvider->isConfigured($brand->organization_id);
    }

    public function createTask(
        Brand $brand,
        string $taskType,
        string $title,
        string $query,
        ?string $category = null,
        ?User $actor = null,
        ?AiConversation $conversation = null
    ): ResearchTask {
        return ResearchTask::create([
            'organization_id' => $brand->organization_id,
            'brand_id' => $brand->id,
            'created_by_user_id' => $actor?->id,
            'ai_conversation_id' => $conversation?->id,
            'task_type' => $taskType,
            'title' => $title,
            'query' => $query,
            'category' => $category,
            'status' => AiTaskStatus::Pending->value,
        ]);
    }

    /**
     * @param  array<string, mixed>|null  $responseSchema
     * @return array{task: ResearchTask, sources: list<ResearchSource>, analysis: array<string, mixed>}
     */
    public function executeTask(
        ResearchTask $task,
        string $analysisPrompt,
        ?array $responseSchema = null
    ): array {
        $brand = $task->brand()->with('organization')->firstOrFail();
        $organization = $brand->organization;

        $task->update([
            'status' => AiTaskStatus::Running->value,
            'started_at' => now(),
            'error_message' => null,
        ]);

        try {
            if (! $this->isLiveResearchAvailable($brand)) {
                throw new RuntimeException('Live research is unavailable because no search/AI research provider is configured.');
            }

            $rawSources = $this->searchProvider->search((string) $task->query, [
                'organization_id' => $organization->id,
                'brand_id' => $brand->id,
            ]);

            $sources = $this->sourceCollector->collect($brand, $task, $rawSources);

            $evidence = array_map(static fn (ResearchSource $s): array => [
                'id' => $s->id,
                'title' => $s->title,
                'url' => $s->canonical_url,
                'publisher' => $s->publisher,
                'published_at' => $s->published_at?->toDateString(),
                'excerpt' => $s->excerpt,
                'verification_status' => $s->verification_status,
            ], $sources);

            $brandContext = $this->contextBuilder->build($organization, $brand);
            $systemInstruction = "You are a Market Research Analyst for {$brand->name}.\n\n{$brandContext}";

            $analysis = $this->researchProvider->analyze(
                organizationId: $organization->id,
                brandId: $brand->id,
                userId: $task->created_by_user_id,
                systemInstruction: $systemInstruction,
                prompt: $analysisPrompt,
                evidence: $evidence,
                responseSchema: $responseSchema,
            );

            if (! empty($analysis['findings']) && is_array($analysis['findings'])) {
                $this->citationService->attachAndStoreFindings($task, $sources, $analysis['findings']);
            }

            $task->update([
                'status' => AiTaskStatus::Completed->value,
                'provider_used' => $this->searchProvider->providerKey() . '+' . $this->researchProvider->providerKey(),
                'source_count' => count($sources),
                'result_summary' => (string) ($analysis['executive_summary'] ?? $analysis['summary'] ?? 'Research completed.'),
                'completed_at' => now(),
            ]);

            $this->activityLogger->log(
                $organization,
                'research.task_completed',
                "Completed research task \"{$task->title}\" with " . count($sources) . ' source(s).',
                $task->createdBy,
                $brand,
                $task
            );

            return [
                'task' => $task->refresh(),
                'sources' => $sources,
                'analysis' => $analysis,
            ];
        } catch (Throwable $e) {
            $task->update([
                'status' => AiTaskStatus::Failed->value,
                'error_message' => $e->getMessage(),
                'completed_at' => now(),
            ]);

            throw $e;
        }
    }
}
