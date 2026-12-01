<?php

namespace App\Services\Studio;

use App\Models\ContentStudioCarousel;
use App\Models\ContentStudioCarouselSlide;
use App\Models\ContentStudioProject;
use App\Models\User;
use App\Services\AI\AIRequestHandler;
use App\Services\AI\BrandContextService;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CarouselStudioService
{
    public function __construct(
        protected AIRequestHandler $requestHandler,
        protected BrandContextService $brandContextService
    ) {}

    public function getOrCreateCarousel(ContentStudioProject $project): ContentStudioCarousel
    {
        return ContentStudioCarousel::firstOrCreate(
            ['content_studio_project_id' => $project->id],
            [
                'organization_id' => $project->organization_id,
                'brand_id' => $project->brand_id,
                'title' => $project->title,
                'aspect_ratio' => '4:5',
            ]
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addSlide(ContentStudioCarousel $carousel, array $data): ContentStudioCarouselSlide
    {
        $nextNumber = ((int) $carousel->slides()->max('slide_number')) + 1;

        return ContentStudioCarouselSlide::create([
            'content_studio_carousel_id' => $carousel->id,
            'organization_id' => $carousel->organization_id,
            'brand_id' => $carousel->brand_id,
            'slide_number' => $data['slide_number'] ?? $nextNumber,
            'headline' => $data['headline'] ?? null,
            'body_copy' => $data['body_copy'] ?? null,
            'supporting_text' => $data['supporting_text'] ?? null,
            'cta' => $data['cta'] ?? null,
            'image_prompt' => $data['image_prompt'] ?? null,
            'asset_id' => $data['asset_id'] ?? null,
            'alt_text' => $data['alt_text'] ?? null,
            'revision_number' => 1,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateSlide(ContentStudioCarouselSlide $slide, array $data): ContentStudioCarouselSlide
    {
        $snapshot = [
            'headline' => $slide->headline,
            'body_copy' => $slide->body_copy,
            'supporting_text' => $slide->supporting_text,
            'cta' => $slide->cta,
            'image_prompt' => $slide->image_prompt,
            'alt_text' => $slide->alt_text,
            'revision_number' => $slide->revision_number,
        ];

        $slide->update([
            'headline' => $data['headline'] ?? $slide->headline,
            'body_copy' => $data['body_copy'] ?? $slide->body_copy,
            'supporting_text' => $data['supporting_text'] ?? $slide->supporting_text,
            'cta' => $data['cta'] ?? $slide->cta,
            'image_prompt' => $data['image_prompt'] ?? $slide->image_prompt,
            'asset_id' => array_key_exists('asset_id', $data) ? $data['asset_id'] : $slide->asset_id,
            'alt_text' => $data['alt_text'] ?? $slide->alt_text,
            'revision_number' => $slide->revision_number + 1,
            'previous_snapshot' => $snapshot,
        ]);

        return $slide->refresh();
    }

    public function duplicateSlide(ContentStudioCarouselSlide $slide): ContentStudioCarouselSlide
    {
        return $this->addSlide($slide->carousel, [
            'headline' => ($slide->headline ?? 'Slide') . ' (Copy)',
            'body_copy' => $slide->body_copy,
            'supporting_text' => $slide->supporting_text,
            'cta' => $slide->cta,
            'image_prompt' => $slide->image_prompt,
            'alt_text' => $slide->alt_text,
        ]);
    }

    public function deleteSlide(ContentStudioCarouselSlide $slide): void
    {
        DB::transaction(function () use ($slide): void {
            $carousel = $slide->carousel;
            $slide->delete();

            $remaining = $carousel->slides()->orderBy('slide_number')->get();
            foreach ($remaining as $idx => $item) {
                $item->update(['slide_number' => $idx + 1]);
            }
        });
    }

    /**
     * @param  list<int>  $orderedSlideIds
     */
    public function reorderSlides(ContentStudioCarousel $carousel, array $orderedSlideIds): void
    {
        DB::transaction(function () use ($carousel, $orderedSlideIds): void {
            foreach ($orderedSlideIds as $index => $slideId) {
                $slide = ContentStudioCarouselSlide::where('content_studio_carousel_id', $carousel->id)
                    ->find($slideId);
                if (! $slide) {
                    throw new InvalidArgumentException("Slide #{$slideId} does not belong to this carousel.");
                }
                $slide->update(['slide_number' => $index + 1]);
            }
        });
    }

    public function generateOutlineWithAi(
        ContentStudioProject $project,
        int $slideCount = 5,
        ?User $actor = null
    ): ContentStudioCarousel {
        $slideCount = max(2, min(10, $slideCount));
        $brand = $project->brand()->with('organization')->firstOrFail();
        $context = $this->brandContextService->buildContext($brand->organization, $brand);

        $prompt = "Create a {$slideCount}-slide social media carousel outline for:\n"
            . "Title: {$project->title}\nTopic: {$project->topic}\nPlatform: {$project->platform->label()}\n"
            . "Return JSON with key `visual_direction` (string) and `slides` (array of objects with headline, body_copy, supporting_text, cta, image_prompt, alt_text).\n"
            . 'For each slide `image_prompt`, write a detailed 70-120 word pin-to-pin diffusion prompt describing ONE single cohesive visual scene (subject, composition, lighting, textures, colors, negative space for headline overlay, and explicitly NO text, NO letters, NO numbers, NO multi-panel collage).';

        $schema = [
            'type' => 'OBJECT',
            'required' => ['visual_direction', 'slides'],
            'properties' => [
                'visual_direction' => ['type' => 'STRING'],
                'slides' => [
                    'type' => 'ARRAY',
                    'items' => [
                        'type' => 'OBJECT',
                        'required' => ['headline', 'body_copy', 'image_prompt'],
                        'properties' => [
                            'headline' => ['type' => 'STRING'],
                            'body_copy' => ['type' => 'STRING'],
                            'supporting_text' => ['type' => 'STRING'],
                            'cta' => ['type' => 'STRING'],
                            'image_prompt' => [
                                'type' => 'STRING',
                                'description' => 'Detailed 70-120 word pin-to-pin image prompt for one single scene with exact composition, lighting, colors, negative space, and no text/collage.',
                            ],
                            'alt_text' => ['type' => 'STRING'],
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
        $slides = is_array($data['slides'] ?? null)
            ? $data['slides']
            : (isset($data[0]) && is_array($data[0]) ? $data : []);

        if ($slides === []) {
            \Illuminate\Support\Facades\Log::warning('Carousel AI returned empty slides', [
                'project_id' => $project->id,
                'finish_reason' => $response->finishReason,
                'content_preview' => mb_substr($response->content, 0, 500),
            ]);

            $preview = trim(mb_substr($response->content, 0, 160));
            throw new \RuntimeException('AI did not return any carousel slides (' . $response->finishReason . ($preview !== '' ? ': ' . $preview : '') . '). Please try again.');
        }

        $carousel = $this->getOrCreateCarousel($project);

        if (! empty($data['visual_direction'])) {
            $carousel->update(['visual_direction' => $data['visual_direction']]);
        }

        foreach ($slides as $item) {
            if (! is_array($item)) {
                continue;
            }
            $this->addSlide($carousel, $item);
        }

        return $carousel->load('slides');
    }

    public function regenerateSlideWithAi(ContentStudioCarouselSlide $slide, ?User $actor = null): ContentStudioCarouselSlide
    {
        $carousel = $slide->carousel;
        $project = $carousel->project;
        $brand = $project->brand()->with('organization')->firstOrFail();
        $context = $this->brandContextService->buildContext($brand->organization, $brand);

        $prompt = "Regenerate slide #{$slide->slide_number} for carousel \"{$carousel->title}\".\n"
            . "Visual direction: {$carousel->visual_direction}\n"
            . "Current headline: {$slide->headline}\n"
            . "Return JSON with keys: headline, body_copy, supporting_text, cta, image_prompt, alt_text.\n"
            . 'For `image_prompt`, write a detailed 70-120 word pin-to-pin image prompt for ONE single scene (exact composition, lighting, textures, colors, negative space, and NO text, NO letters, NO collage).';

        $schema = [
            'type' => 'OBJECT',
            'properties' => [
                'headline' => ['type' => 'STRING'],
                'body_copy' => ['type' => 'STRING'],
                'supporting_text' => ['type' => 'STRING'],
                'cta' => ['type' => 'STRING'],
                'image_prompt' => ['type' => 'STRING'],
                'alt_text' => ['type' => 'STRING'],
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
            temperature: 0.75,
        );

        return $this->updateSlide($slide, $response->structuredData ?? []);
    }
}
