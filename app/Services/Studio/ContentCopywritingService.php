<?php

namespace App\Services\Studio;

use App\Models\ContentStudioProject;
use App\Models\ContentStudioVariation;
use App\Models\User;
use App\Services\AI\AIRequestHandler;
use App\Services\AI\BrandContextService;
use RuntimeException;

class ContentCopywritingService
{
    public function __construct(
        protected AIRequestHandler $requestHandler,
        protected BrandContextService $brandContextService
    ) {}

    /**
     * Generate 1..5 copy variations for a studio project using the configured Gemini provider.
     *
     * @return list<ContentStudioVariation>
     */
    public function generateVariations(
        ContentStudioProject $project,
        string $variationType = 'medium_caption',
        int $count = 3,
        string $language = 'en',
        ?string $customInstructions = null,
        ?User $actor = null
    ): array {
        $count = max(1, min(5, $count));
        $brand = $project->brand()->with('organization')->firstOrFail();
        $organization = $brand->organization;

        $context = $this->brandContextService->buildContext($organization, $brand);
        $platformConfig = config("social.platforms.{$project->platform->value}", []);
        $maxLen = $platformConfig['max_caption_length'] ?? 2200;

        $systemInstruction = $context['system_instruction']
            . "\n\nRole: Senior Social Media Copywriter. Respect brand guidelines and restricted topics. Never invent prices, discounts, or unverified claims.";

        $prompt = "Generate {$count} distinct {$variationType} variation(s) in language '{$language}' for {$project->platform->label()} ({$project->content_format->label()}).\n"
            . "Project Title: {$project->title}\n"
            . 'Topic/Idea: ' . ($project->topic ?: 'Brand-aligned post') . "\n"
            . "Objective: {$project->objective->label()}\n"
            . 'Target Audience: ' . ($project->target_audience ?: 'Brand audience') . "\n"
            . "Platform caption limit guideline: {$maxLen} characters.\n"
            . ($customInstructions ? "Additional Instructions: {$customInstructions}\n" : '')
            . 'Return JSON with key `variations` containing objects with: headline, hook, primary_text, supporting_text, cta, hashtags (array), keywords (array), pinned_comment, thumbnail_title.';

        $schema = [
            'type' => 'OBJECT',
            'properties' => [
                'variations' => [
                    'type' => 'ARRAY',
                    'items' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'headline' => ['type' => 'STRING'],
                            'hook' => ['type' => 'STRING'],
                            'primary_text' => ['type' => 'STRING'],
                            'supporting_text' => ['type' => 'STRING'],
                            'cta' => ['type' => 'STRING'],
                            'hashtags' => ['type' => 'ARRAY', 'items' => ['type' => 'STRING']],
                            'keywords' => ['type' => 'ARRAY', 'items' => ['type' => 'STRING']],
                            'pinned_comment' => ['type' => 'STRING'],
                            'thumbnail_title' => ['type' => 'STRING'],
                        ],
                    ],
                ],
            ],
        ];

        $response = $this->requestHandler->send(
            organization: $organization,
            brand: $brand,
            user: $actor,
            conversation: null,
            systemInstruction: $systemInstruction,
            messages: [['role' => 'user', 'content' => $prompt]],
            responseSchema: $schema,
            temperature: 0.75,
        );

        $items = $response->structuredData['variations'] ?? [];
        if (! is_array($items) || count($items) === 0) {
            throw new RuntimeException('AI provider returned no valid copy variations.');
        }

        $nextVersion = ((int) $project->variations()->max('version_number')) + 1;
        $created = [];

        foreach ($items as $idx => $item) {
            if (! is_array($item) || empty($item['primary_text'])) {
                continue;
            }

            $variation = ContentStudioVariation::create([
                'organization_id' => $project->organization_id,
                'brand_id' => $project->brand_id,
                'content_studio_project_id' => $project->id,
                'version_number' => $nextVersion,
                'variation_type' => $variationType,
                'platform' => $project->platform->value,
                'language' => $language,
                'headline' => $item['headline'] ?? null,
                'hook' => $item['hook'] ?? null,
                'primary_text' => (string) $item['primary_text'],
                'supporting_text' => $item['supporting_text'] ?? null,
                'cta' => $item['cta'] ?? null,
                'hashtags' => is_array($item['hashtags'] ?? null) ? $item['hashtags'] : [],
                'keywords' => is_array($item['keywords'] ?? null) ? $item['keywords'] : [],
                'pinned_comment' => $item['pinned_comment'] ?? null,
                'thumbnail_title' => $item['thumbnail_title'] ?? null,
                'is_selected' => $idx === 0 && ! $project->selected_variation_id,
                'created_by_user_id' => $actor?->id,
            ]);

            if ($variation->is_selected) {
                $project->update(['selected_variation_id' => $variation->id]);
            }

            $created[] = $variation;
        }

        $project->update([
            'current_version' => $nextVersion,
            'status' => 'ready_for_review',
        ]);

        return $created;
    }

    public function transformVariation(
        ContentStudioVariation $variation,
        string $action,
        ?string $targetPlatformOrLanguage = null,
        ?User $actor = null
    ): ContentStudioVariation {
        $project = $variation->project;
        $brand = $project->brand()->with('organization')->firstOrFail();

        $instruction = match ($action) {
            'shorten' => 'Make this copy significantly shorter and punchier while keeping the core CTA.',
            'expand' => 'Expand this copy with richer storytelling and value points.',
            'conversational' => 'Rewrite in a warm, conversational tone.',
            'professional' => 'Rewrite in a crisp, authoritative professional tone.',
            'persuasive' => 'Rewrite to be more persuasive and conversion-focused without inventing offers.',
            'improve_hook' => 'Keep the body mostly intact but write a much stronger opening hook.',
            'improve_cta' => 'Strengthen the call-to-action.',
            'adapt_platform' => 'Adapt this copy specifically for platform: ' . ($targetPlatformOrLanguage ?: 'linkedin'),
            'translate' => 'Translate this copy accurately into language: ' . ($targetPlatformOrLanguage ?: 'es'),
            default => 'Refine and polish this copy.',
        };

        $context = $this->brandContextService->buildContext($brand->organization, $brand);
        $prompt = "{$instruction}\n\nOriginal Copy:\nHeadline: {$variation->headline}\nHook: {$variation->hook}\nPrimary Text: {$variation->primary_text}\nCTA: {$variation->cta}\n\nReturn JSON with keys: headline, hook, primary_text, cta, hashtags (array).";

        $schema = [
            'type' => 'OBJECT',
            'properties' => [
                'headline' => ['type' => 'STRING'],
                'hook' => ['type' => 'STRING'],
                'primary_text' => ['type' => 'STRING'],
                'cta' => ['type' => 'STRING'],
                'hashtags' => ['type' => 'ARRAY', 'items' => ['type' => 'STRING']],
            ],
        ];

        $response = $this->requestHandler->send(
            organization: $brand->organization,
            brand: $brand,
            user: $actor,
            conversation: null,
            systemInstruction: $context['system_instruction'],
            messages: [['role' => 'user', 'content' => $prompt]],
            responseSchema: $schema,
            temperature: 0.65,
        );

        $data = $response->structuredData ?? [];
        if (empty($data['primary_text'])) {
            throw new RuntimeException('Failed to transform variation.');
        }

        $nextVersion = ((int) $project->variations()->max('version_number')) + 1;

        return ContentStudioVariation::create([
            'organization_id' => $project->organization_id,
            'brand_id' => $project->brand_id,
            'content_studio_project_id' => $project->id,
            'version_number' => $nextVersion,
            'variation_type' => $action === 'adapt_platform' ? 'platform_adaptation' : $variation->variation_type,
            'platform' => $action === 'adapt_platform' && $targetPlatformOrLanguage ? $targetPlatformOrLanguage : $variation->platform,
            'language' => $action === 'translate' && $targetPlatformOrLanguage ? $targetPlatformOrLanguage : $variation->language,
            'headline' => $data['headline'] ?? $variation->headline,
            'hook' => $data['hook'] ?? $variation->hook,
            'primary_text' => (string) $data['primary_text'],
            'supporting_text' => $variation->supporting_text,
            'cta' => $data['cta'] ?? $variation->cta,
            'hashtags' => is_array($data['hashtags'] ?? null) ? $data['hashtags'] : $variation->hashtags,
            'keywords' => $variation->keywords,
            'is_selected' => false,
            'created_by_user_id' => $actor?->id,
        ]);
    }
}
