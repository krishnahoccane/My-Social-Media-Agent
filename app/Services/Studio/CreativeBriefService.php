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
            . 'Return JSON with keys: key_message, creative_direction, visual_mood, suggested_colors (array), image_composition, subject_setting, text_overlay, cta, asset_requirements, ai_generation_instructions.';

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
                'ai_generation_instructions' => ['type' => 'STRING'],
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
