<?php

namespace App\Services\Studio;

use App\Models\ContentStudioProject;
use App\Models\ContentStudioStoryboard;
use App\Models\ContentStudioStoryboardScene;
use App\Models\User;
use App\Services\AI\AIRequestHandler;
use App\Services\AI\BrandContextService;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class StoryboardStudioService
{
    public function __construct(
        protected AIRequestHandler $requestHandler,
        protected BrandContextService $brandContextService
    ) {}

    public function getOrCreateStoryboard(ContentStudioProject $project): ContentStudioStoryboard
    {
        return ContentStudioStoryboard::firstOrCreate(
            ['content_studio_project_id' => $project->id],
            [
                'organization_id' => $project->organization_id,
                'brand_id' => $project->brand_id,
                'title' => $project->title,
            ]
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addScene(ContentStudioStoryboard $storyboard, array $data): ContentStudioStoryboardScene
    {
        $nextNumber = ((int) $storyboard->scenes()->max('scene_number')) + 1;

        return ContentStudioStoryboardScene::create([
            'content_studio_storyboard_id' => $storyboard->id,
            'organization_id' => $storyboard->organization_id,
            'brand_id' => $storyboard->brand_id,
            'scene_number' => $data['scene_number'] ?? $nextNumber,
            'duration_seconds' => max(1, (int) ($data['duration_seconds'] ?? 5)),
            'visual_description' => (string) ($data['visual_description'] ?? ''),
            'camera_direction' => $data['camera_direction'] ?? null,
            'voiceover' => $data['voiceover'] ?? null,
            'on_screen_text' => $data['on_screen_text'] ?? null,
            'transition' => $data['transition'] ?? null,
            'required_assets' => $data['required_assets'] ?? null,
            'asset_id' => $data['asset_id'] ?? null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateScene(ContentStudioStoryboardScene $scene, array $data): ContentStudioStoryboardScene
    {
        $scene->update([
            'duration_seconds' => max(1, (int) ($data['duration_seconds'] ?? $scene->duration_seconds)),
            'visual_description' => $data['visual_description'] ?? $scene->visual_description,
            'camera_direction' => $data['camera_direction'] ?? $scene->camera_direction,
            'voiceover' => $data['voiceover'] ?? $scene->voiceover,
            'on_screen_text' => $data['on_screen_text'] ?? $scene->on_screen_text,
            'transition' => $data['transition'] ?? $scene->transition,
            'required_assets' => $data['required_assets'] ?? $scene->required_assets,
        ]);

        return $scene->refresh();
    }

    /**
     * @param  list<int>  $orderedSceneIds
     */
    public function reorderScenes(ContentStudioStoryboard $storyboard, array $orderedSceneIds): void
    {
        DB::transaction(function () use ($storyboard, $orderedSceneIds): void {
            foreach ($orderedSceneIds as $index => $sceneId) {
                $scene = ContentStudioStoryboardScene::where('content_studio_storyboard_id', $storyboard->id)
                    ->find($sceneId);
                if (! $scene) {
                    throw new InvalidArgumentException("Scene #{$sceneId} does not belong to this storyboard.");
                }
                $scene->update(['scene_number' => $index + 1]);
            }
        });
    }

    public function deleteScene(ContentStudioStoryboardScene $scene): void
    {
        DB::transaction(function () use ($scene): void {
            $storyboard = $scene->storyboard;
            $scene->delete();

            $remaining = $storyboard->scenes()->orderBy('scene_number')->get();
            foreach ($remaining as $idx => $item) {
                $item->update(['scene_number' => $idx + 1]);
            }
        });
    }

    public function generateWithAi(
        ContentStudioProject $project,
        int $sceneCount = 5,
        ?User $actor = null
    ): ContentStudioStoryboard {
        $sceneCount = max(2, min(12, $sceneCount));
        $brand = $project->brand()->with('organization')->firstOrFail();
        $context = $this->brandContextService->buildContext($brand->organization, $brand);

        $prompt = "Create a short-form video / Reel script and {$sceneCount}-scene storyboard for:\n"
            . "Title: {$project->title}\nTopic: {$project->topic}\nPlatform: {$project->platform->label()}\n"
            . "Return JSON with keys: opening_hook, full_script, music_direction, cta, thumbnail_concept, caption_suggestion, hashtags (array), scenes (array of objects with duration_seconds, visual_description, camera_direction, voiceover, on_screen_text, transition, required_assets).\n"
            . 'For `thumbnail_concept` and each scene `visual_description`, write a detailed pin-to-pin visual description (subject, foreground/background composition, lighting, colors, framing).';

        $schema = [
            'type' => 'OBJECT',
            'required' => ['opening_hook', 'full_script', 'scenes'],
            'properties' => [
                'opening_hook' => ['type' => 'STRING'],
                'full_script' => ['type' => 'STRING'],
                'music_direction' => ['type' => 'STRING'],
                'cta' => ['type' => 'STRING'],
                'thumbnail_concept' => [
                    'type' => 'STRING',
                    'description' => 'Detailed pin-to-pin thumbnail visual prompt describing one single scene, lighting, colors, and negative space with no garbled text.',
                ],
                'caption_suggestion' => ['type' => 'STRING'],
                'hashtags' => ['type' => 'ARRAY', 'items' => ['type' => 'STRING']],
                'scenes' => [
                    'type' => 'ARRAY',
                    'items' => [
                        'type' => 'OBJECT',
                        'required' => ['duration_seconds', 'visual_description'],
                        'properties' => [
                            'duration_seconds' => ['type' => 'INTEGER'],
                            'visual_description' => [
                                'type' => 'STRING',
                                'description' => 'Detailed visual shot description with subject, composition, lighting, and setting.',
                            ],
                            'camera_direction' => ['type' => 'STRING'],
                            'voiceover' => ['type' => 'STRING'],
                            'on_screen_text' => ['type' => 'STRING'],
                            'transition' => ['type' => 'STRING'],
                            'required_assets' => ['type' => 'STRING'],
                        ],
                    ],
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
            temperature: 0.7,
        );

        $data = $response->structuredData ?? [];
        $scenes = array_values(array_filter(
            is_array($data['scenes'] ?? null) ? $data['scenes'] : [],
            fn ($item) => is_array($item) && ! empty($item['visual_description'])
        ));

        if ($scenes === []) {
            \Illuminate\Support\Facades\Log::warning('Storyboard AI returned empty scenes', [
                'project_id' => $project->id,
                'finish_reason' => $response->finishReason,
                'content_preview' => mb_substr($response->content, 0, 500),
            ]);

            $preview = trim(mb_substr($response->content, 0, 160));
            throw new \RuntimeException('AI did not return any storyboard scenes (' . $response->finishReason . ($preview !== '' ? ': ' . $preview : '') . '). Please try again.');
        }

        $storyboard = $this->getOrCreateStoryboard($project);

        $storyboard->update([
            'opening_hook' => $data['opening_hook'] ?? $storyboard->opening_hook,
            'full_script' => $data['full_script'] ?? $storyboard->full_script,
            'music_direction' => $data['music_direction'] ?? $storyboard->music_direction,
            'cta' => $data['cta'] ?? $storyboard->cta,
            'thumbnail_concept' => $data['thumbnail_concept'] ?? $storyboard->thumbnail_concept,
            'caption_suggestion' => $data['caption_suggestion'] ?? $storyboard->caption_suggestion,
            'hashtags' => is_array($data['hashtags'] ?? null) ? $data['hashtags'] : [],
        ]);

        foreach ($scenes as $item) {
            $this->addScene($storyboard, $item);
        }

        return $storyboard->load('scenes');
    }
}
