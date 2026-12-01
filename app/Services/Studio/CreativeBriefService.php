<?php

namespace App\Services\Studio;

use App\Models\ContentStudioBrief;
use App\Models\ContentStudioBriefRevision;
use App\Models\ContentStudioProject;
use App\Models\User;
use App\Services\AI\AIRequestHandler;
use App\Services\AI\BrandContextService;
use Illuminate\Support\Facades\DB;

class CreativeBriefService
{
    public function __construct(
        protected AIRequestHandler $requestHandler,
        protected BrandContextService $brandContextService
    ) {}

    public function generateBrief(ContentStudioProject $project, ?User $actor = null): ContentStudioBrief
    {
        $brand = $project->brand()->with('organization')->firstOrFail();
        $context = $this->brandContextService->buildContext($brand->organization, $brand);
        $platformConfig = config("social.platforms.{$project->platform->value}", []);
        $dimensions = $platformConfig['recommended_dimensions'] ?? '1080x1080';

        $prompt = "Create a detailed creative brief for:\n"
            . "Title: {$project->title}\nTopic: {$project->topic}\nPlatform: {$project->platform->label()}\nFormat: {$project->content_format->label()}\nRecommended dimensions: {$dimensions}\n"
            . "Return JSON with keys: key_message, creative_direction, visual_mood, suggested_colors (array), image_composition, subject_setting, text_overlay, cta, asset_requirements, ai_generation_instructions.\n\n"
            . "CRITICAL RULES for `ai_generation_instructions`:\n"
            . "- Write a very detailed, pin-to-pin, production-ready AI image generation prompt (90-160 words) for a SINGLE cohesive visual scene.\n"
            . "- Specify exact subject(s), foreground/midground/background placement, camera angle/lens framing, lighting (e.g. studio rim light, soft diffused daylight), material textures (e.g. frosted glass, matte ceramic, brushed aluminum), and exact color palette/hex tones matching the brand.\n"
            . "- Leave intentional uncluttered negative space (e.g. left 35% or top third) if text overlay is planned.\n"
            . "- STRICTLY forbid multi-panel grids, split slides, collages, readable paragraphs, gibberish labels, or watermarks—explicitly instruct 'single unified scene, no text, no letters, no numbers, no collage, no split panels'.";

        $schema = [
            'type' => 'OBJECT',
            'properties' => [
                'key_message' => ['type' => 'STRING'],
                'creative_direction' => ['type' => 'STRING'],
                'visual_mood' => ['type' => 'STRING'],
                'suggested_colors' => ['type' => 'ARRAY', 'items' => ['type' => 'STRING']],
                'image_composition' => ['type' => 'STRING'],
                'subject_setting' => ['type' => 'STRING'],
                'text_overlay' => ['type' => 'STRING'],
                'cta' => ['type' => 'STRING'],
                'asset_requirements' => ['type' => 'STRING'],
                'ai_generation_instructions' => [
                    'type' => 'STRING',
                    'description' => 'Detailed 90-160 word pin-to-pin AI image generation prompt describing a single cohesive scene with exact composition, camera angle, lighting, textures, brand colors, negative space, and zero text/collage.',
                ],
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
            temperature: 0.6,
        );

        $data = $response->structuredData ?? [];

        return $this->upsertBrief($project, [
            'project_title' => $project->title,
            'objective' => $project->objective->label(),
            'target_audience' => $project->target_audience,
            'output_dimensions' => $dimensions,
            'key_message' => $data['key_message'] ?? $project->topic,
            'creative_direction' => $data['creative_direction'] ?? '',
            'visual_mood' => $data['visual_mood'] ?? '',
            'suggested_colors' => $data['suggested_colors'] ?? [],
            'image_composition' => $data['image_composition'] ?? '',
            'subject_setting' => $data['subject_setting'] ?? '',
            'text_overlay' => $data['text_overlay'] ?? '',
            'cta' => $data['cta'] ?? '',
            'asset_requirements' => $data['asset_requirements'] ?? '',
            'ai_generation_instructions' => $data['ai_generation_instructions'] ?? '',
        ], $actor);
    }

    public function generatePinToPinImagePrompt(
        ContentStudioProject $project,
        ?string $rawIdea = null,
        string $aspectRatio = '1:1',
        ?User $actor = null
    ): string {
        $brand = $project->brand()->with('organization')->firstOrFail();
        $context = $this->brandContextService->buildContext($brand->organization, $brand);
        $brief = $project->brief;

        $prompt = "Write a single, ultra-detailed, pin-to-pin AI image generation prompt (100-160 words) for Flux / SDXL.\n"
            . "Brand: {$brand->name}\n"
            . "Project Title: {$project->title}\n"
            . "Topic / Concept: " . ($rawIdea ?: $project->topic ?: $project->title) . "\n"
            . "Aspect Ratio: {$aspectRatio}\n"
            . ($brief?->creative_direction ? "Creative Direction: {$brief->creative_direction}\n" : '')
            . ($brief?->visual_mood ? "Visual Mood: {$brief->visual_mood}\n" : '')
            . "\nREQUIREMENTS:\n"
            . "1. Describe ONE single cohesive scene (no multi-panel grids, no slide collages, no split frames).\n"
            . "2. Specify exact subject, foreground/midground/background layout, camera angle/framing, studio lighting, shadows, reflections, material textures, and brand-aligned color palette.\n"
            . "3. Reserve clean, uncluttered negative space for later typography overlay.\n"
            . "4. End with: 'single unified scene, no text, no letters, no numbers, no gibberish labels, no collage, no split panels, no watermarks.'\n"
            . 'Return ONLY the final image prompt text with no markdown or quotes.';

        $response = $this->requestHandler->send(
            organization: $brand->organization,
            brand: $brand,
            user: $actor,
            conversation: null,
            systemInstruction: $context['system_instruction'],
            messages: [['role' => 'user', 'content' => $prompt]],
            temperature: 0.6,
        );

        return trim($response->content);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function upsertBrief(ContentStudioProject $project, array $data, ?User $actor = null): ContentStudioBrief
    {
        return DB::transaction(function () use ($project, $data, $actor): ContentStudioBrief {
            $existing = $project->brief()->first();
            $nextRevision = $existing ? $existing->revision_number + 1 : 1;

            $brief = ContentStudioBrief::updateOrCreate(
                ['content_studio_project_id' => $project->id],
                array_merge($data, [
                    'organization_id' => $project->organization_id,
                    'brand_id' => $project->brand_id,
                    'revision_number' => $nextRevision,
                ])
            );

            ContentStudioBriefRevision::create([
                'content_studio_brief_id' => $brief->id,
                'organization_id' => $project->organization_id,
                'brand_id' => $project->brand_id,
                'revision_number' => $nextRevision,
                'snapshot' => $brief->toArray(),
                'changed_by_user_id' => $actor?->id,
                'created_at' => now(),
            ]);

            return $brief->refresh();
        });
    }
}
