<?php

namespace App\Services\AI\Agents;

use App\Enums\ContentFormat;
use App\Enums\ContentObjective;
use App\Enums\ContentPlanningStatus;
use App\Enums\SocialPlatform;
use App\Models\Brand;
use App\Models\BrandTrend;
use App\Models\ContentBatch;
use App\Models\ContentCalendarEntry;
use App\Models\ContentPillar;
use App\Models\ContentPlanGeneration;
use App\Models\SeasonalOpportunity;
use App\Models\User;
use App\Services\AI\AIRequestHandler;
use App\Services\AI\BrandContextService;
use App\Services\Content\ContentCalendarService;
use App\Services\Content\ContentStrategyService;
use Throwable;

class ContentPlanningAgent
{
    public function __construct(
        protected AIRequestHandler $requestHandler,
        protected BrandContextService $brandContextService,
        protected ContentStrategyService $strategyService,
        protected ContentCalendarService $calendarService
    ) {}

    /**
     * Generate a validated, reviewable content plan proposal without overwriting existing entries.
     *
     * @param  list<string>  $platforms
     * @return array{generation: ContentPlanGeneration, proposals: list<array<string, mixed>>}
     */
    public function generateProposal(
        Brand $brand,
        User $user,
        string $prompt,
        ?ContentBatch $batch = null,
        array $platforms = ['instagram', 'linkedin'],
        int $postCount = 6,
        bool $includeResearch = true
    ): array {
        $organization = $brand->organization;
        $strategy = $this->strategyService->getOrCreateStrategy($brand);
        $pillars = ContentPillar::forBrand($brand)->where('is_active', true)->get();

        $context = $this->brandContextService->buildContext($organization, $brand);
        $systemInstruction = $context['system_instruction']
            . "\n\nRole: Content Strategist & Calendar Planner. Distinguish sourced research from AI recommendations. Never invent analytics.";

        $pillarList = $pillars->map(fn ($p) => "ID {$p->id}: {$p->name} ({$p->target_percentage}%, objective: {$p->objective->value})")->implode("\n");

        $researchContext = '';
        if ($includeResearch) {
            $trends = BrandTrend::forBrand($brand)->where('is_archived', false)->orderByDesc('opportunity_score')->limit(5)->get();
            $opps = SeasonalOpportunity::forBrand($brand)->where('starts_on', '>=', now()->toDateString())->orderBy('starts_on')->limit(4)->get();
            $researchContext = "Saved/Active Trends:\n" . ($trends->map(fn ($t) => "- [Trend #{$t->id}] {$t->title}")->implode("\n") ?: 'None')
                . "\nUpcoming Opportunities:\n" . ($opps->map(fn ($o) => "- {$o->event_name} ({$o->starts_on->toDateString()})")->implode("\n") ?: 'None');
        }

        $windowNote = $batch
            ? "Target Batch #{$batch->batch_number} ({$batch->publishing_period_key}), publishing window {$batch->publishing_starts_at->toDateString()} to {$batch->publishing_ends_at->toDateString()}."
            : 'Schedule dates starting from ' . now($brand->timezone ?: 'UTC')->addDays(2)->toDateString() . '.';

        $fullPrompt = "{$prompt}\n\nGenerate {$postCount} deeply detailed content calendar entries across platforms: " . implode(', ', $platforms)
            . ".\n{$windowNote}\nTimezone: {$brand->timezone}\nPositioning: {$strategy->positioning}\nAvailable Pillars:\n{$pillarList}\n{$researchContext}\n\n"
            . "QUALITY & DEPTH REQUIREMENTS (strictly follow):\n"
            . "- Do NOT write one-line summaries for `content_idea` or `creative_brief`.\n"
            . "- `content_idea` MUST be thorough (4-6 sentences): include the scroll-stopping opening hook, the core story/educational angle, specific talking points (or slide-by-slide / scene-by-scene outline), audience pain point addressed, and desired reader takeaway.\n"
            . "- `creative_brief` MUST be production-ready (5-8 sentences): specify visual composition & subject, mood/lighting/color direction, exact on-screen text overlay or headline ideas, format-specific execution (carousel slides, reel shot/audio pacing, or static layout hierarchy), brand tone, and CTA placement.";

        $schema = [
            'type' => 'OBJECT',
            'properties' => [
                'entries' => [
                    'type' => 'ARRAY',
                    'items' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'title' => ['type' => 'STRING'],
                            'content_idea' => [
                                'type' => 'STRING',
                                'description' => 'Detailed 4-6 sentence content concept covering hook, core angle, key talking points or slide/scene breakdown, and audience takeaway.',
                            ],
                            'creative_brief' => [
                                'type' => 'STRING',
                                'description' => 'Comprehensive 5-8 sentence production brief covering visual composition, lighting/color/typography direction, text overlay copy, format execution, and tone.',
                            ],
                            'platform' => ['type' => 'STRING'],
                            'content_format' => ['type' => 'STRING'],
                            'content_pillar_id' => ['type' => 'INTEGER'],
                            'primary_objective' => ['type' => 'STRING'],
                            'target_audience' => ['type' => 'STRING'],
                            'suggested_publish_date' => ['type' => 'STRING'],
                            'suggested_publish_time' => ['type' => 'STRING'],
                            'CTA_direction' => ['type' => 'STRING'],
                            'hashtag_direction' => ['type' => 'STRING'],
                            'related_research_ids' => ['type' => 'ARRAY', 'items' => ['type' => 'INTEGER']],
                            'strategic_reason' => ['type' => 'STRING'],
                        ],
                    ],
                ],
            ],
        ];

        $generation = ContentPlanGeneration::create([
            'organization_id' => $organization->id,
            'brand_id' => $brand->id,
            'content_batch_id' => $batch?->id,
            'created_by_user_id' => $user->id,
            'prompt' => $prompt,
            'status' => 'running',
        ]);

        try {
            $response = $this->requestHandler->send(
                organization: $organization,
                brand: $brand,
                user: $user,
                conversation: null,
                systemInstruction: $systemInstruction,
                messages: [['role' => 'user', 'content' => $fullPrompt]],
                responseSchema: $schema,
                temperature: 0.6,
            );

            $rawEntries = $response->structuredData['entries'] ?? [];
            $validated = $this->validateProposedEntries($brand, $pillars->pluck('id')->all(), $rawEntries, $batch);

            $generation->update([
                'status' => 'completed',
                'proposed_entries_count' => count($validated),
                'raw_response' => ['entries' => $validated],
            ]);

            return [
                'generation' => $generation->refresh(),
                'proposals' => $validated,
            ];
        } catch (Throwable $e) {
            $generation->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * @param  list<int>  $validPillarIds
     * @param  list<array<string, mixed>>  $rawEntries
     * @return list<array<string, mixed>>
     */
    protected function validateProposedEntries(
        Brand $brand,
        array $validPillarIds,
        array $rawEntries,
        ?ContentBatch $batch
    ): array {
        $existingTitles = ContentCalendarEntry::forBrand($brand)
            ->pluck('title')
            ->map(fn ($t) => strtolower(trim((string) $t)))
            ->all();

        $validated = [];
        foreach ($rawEntries as $item) {
            if (! is_array($item) || empty($item['title'])) {
                continue;
            }

            $titleKey = strtolower(trim((string) $item['title']));
            if (in_array($titleKey, $existingTitles, true)) {
                continue;
            }

            $platform = SocialPlatform::tryFrom((string) ($item['platform'] ?? ''));
            if (! $platform) {
                continue;
            }

            $requestedFormat = (string) ($item['content_format'] ?? 'single_image');
            $supportedFormats = ContentFormat::supportedForPlatform($platform->value);
            $format = in_array($requestedFormat, $supportedFormats, true)
                ? $requestedFormat
                : $supportedFormats[0];

            $pillarId = isset($item['content_pillar_id']) && in_array((int) $item['content_pillar_id'], $validPillarIds, true)
                ? (int) $item['content_pillar_id']
                : ($validPillarIds[0] ?? null);

            $dateStr = (string) ($item['suggested_publish_date'] ?? '');
            if (! strtotime($dateStr)) {
                $dateStr = $batch
                    ? $batch->publishing_starts_at->toDateString()
                    : now($brand->timezone ?: 'UTC')->addDays(2)->toDateString();
            }

            $objective = ContentObjective::tryFrom((string) ($item['primary_objective'] ?? 'brand_awareness'))
                ?? ContentObjective::BrandAwareness;

            $validated[] = [
                'title' => mb_substr((string) $item['title'], 0, 250),
                'content_idea' => (string) ($item['content_idea'] ?? ''),
                'creative_brief' => (string) ($item['creative_brief'] ?? ''),
                'platform' => $platform->value,
                'content_format' => $format,
                'content_pillar_id' => $pillarId,
                'primary_objective' => $objective->value,
                'target_audience' => (string) ($item['target_audience'] ?? $brand->target_audience ?? ''),
                'planned_publish_date' => date('Y-m-d', strtotime($dateStr)),
                'planned_publish_time' => preg_match('/^\d{2}:\d{2}$/', (string) ($item['suggested_publish_time'] ?? ''))
                    ? (string) $item['suggested_publish_time']
                    : '09:00',
                'timezone' => $brand->timezone ?: 'UTC',
                'cta_direction' => (string) ($item['CTA_direction'] ?? ''),
                'hashtag_direction' => (string) ($item['hashtag_direction'] ?? ''),
                'research_reference_ids' => is_array($item['related_research_ids'] ?? null) ? $item['related_research_ids'] : [],
                'strategic_reason' => (string) ($item['strategic_reason'] ?? ''),
                'content_batch_id' => $batch?->id,
                'planning_status' => ContentPlanningStatus::Idea->value,
            ];

            $existingTitles[] = $titleKey;
        }

        return $validated;
    }

    /**
     * Persist user-approved proposals into the content calendar.
     *
     * @param  list<array<string, mixed>>  $proposals
     * @return list<ContentCalendarEntry>
     */
    public function acceptProposals(
        Brand $brand,
        array $proposals,
        User $actor,
        ?ContentPlanGeneration $generation = null
    ): array {
        $created = [];
        foreach ($proposals as $proposal) {
            $created[] = $this->calendarService->createEntry($brand, $proposal, $actor);
        }

        if ($generation) {
            $generation->update(['accepted_entries_count' => count($created)]);
        }

        return $created;
    }
}
