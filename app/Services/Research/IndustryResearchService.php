<?php

namespace App\Services\Research;

use App\Models\Brand;
use App\Models\IndustryResearchReport;
use App\Models\ResearchSource;
use App\Models\User;

class IndustryResearchService
{
    public function __construct(
        protected ResearchOrchestrator $orchestrator
    ) {}

    public function research(
        Brand $brand,
        string $researchQuestion,
        ?string $researchPeriod = null,
        ?User $actor = null
    ): IndustryResearchReport {
        $industry = $brand->industry ?: 'General';
        $period = $researchPeriod ?: date('Y');

        $task = $this->orchestrator->createTask(
            $brand,
            'industry',
            "Industry Research: {$industry}",
            $researchQuestion,
            'industry',
            $actor
        );

        $prompt = "Conduct industry-level research for {$brand->name} ({$industry}) answering: \"{$researchQuestion}\" (Period: {$period}). "
            . 'Return JSON with keys: title, executive_summary, key_findings (array of strings), opportunities (array of strings), risks (array of strings), confidence_assessment (string).';

        $schema = [
            'type' => 'OBJECT',
            'properties' => [
                'title' => ['type' => 'STRING'],
                'executive_summary' => ['type' => 'STRING'],
                'key_findings' => ['type' => 'ARRAY', 'items' => ['type' => 'STRING']],
                'opportunities' => ['type' => 'ARRAY', 'items' => ['type' => 'STRING']],
                'risks' => ['type' => 'ARRAY', 'items' => ['type' => 'STRING']],
                'confidence_assessment' => ['type' => 'STRING'],
            ],
        ];

        $execution = $this->orchestrator->executeTask($task, $prompt, $schema);
        $analysis = $execution['analysis'];
        $sources = array_map(static fn (ResearchSource $s): array => [
            'id' => $s->id,
            'title' => $s->title,
            'url' => $s->canonical_url,
            'domain' => $s->domain,
            'published_at' => $s->published_at?->toDateString(),
        ], $execution['sources']);

        return IndustryResearchReport::create([
            'organization_id' => $brand->organization_id,
            'brand_id' => $brand->id,
            'research_task_id' => $execution['task']->id,
            'created_by_user_id' => $actor?->id,
            'title' => mb_substr((string) ($analysis['title'] ?? "Industry Research: {$industry}"), 0, 250),
            'research_question' => $researchQuestion,
            'industry' => $industry,
            'research_period' => $period,
            'executive_summary' => (string) ($analysis['executive_summary'] ?? ''),
            'key_findings' => $analysis['key_findings'] ?? [],
            'opportunities' => $analysis['opportunities'] ?? [],
            'risks' => $analysis['risks'] ?? [],
            'sources' => $sources,
            'confidence_assessment' => (string) ($analysis['confidence_assessment'] ?? 'Evidence-based AI assessment'),
            'researched_at' => now(),
        ]);
    }
}
