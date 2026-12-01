<?php

namespace App\Livewire\Studio;

use App\Jobs\GenerateImageAssetJob;
use App\Models\ContentCalendarEntry;
use App\Models\ContentStudioCarouselSlide;
use App\Models\ContentStudioProject;
use App\Models\ContentStudioStoryboardScene;
use App\Models\ContentStudioVariation;
use App\Services\Studio\CarouselStudioService;
use App\Services\Studio\ContentCopywritingService;
use App\Services\Studio\ContentStudioService;
use App\Services\Studio\CreativeBriefService;
use App\Services\Studio\ImageGenerationManager;
use App\Services\Studio\StoryboardStudioService;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Throwable;

class ContentStudioWorkspace extends Component
{
    public ContentStudioProject $project;
    public string $activeTab = 'copy';

    // Copywriting controls
    public string $variationType = 'medium_caption';
    public int $variationCount = 3;
    public string $language = 'en';
    public string $copyInstructions = '';

    // Brief editor
    public string $briefKeyMessage = '';
    public string $briefCreativeDirection = '';
    public string $briefVisualMood = '';
    public string $briefTextOverlay = '';
    public string $briefCta = '';

    // Image generation controls
    public string $imagePrompt = '';
    public string $negativePrompt = '';
    public string $aspectRatio = '1:1';
    public int $imageCount = 1;

    // Calendar attach
    public ?int $attachCalendarEntryId = null;
    public ?string $errorMessage = null;

    public function mount(ContentStudioProject $project): void
    {
        Gate::authorize('view', $project);
        $this->project = $project;
        $this->attachCalendarEntryId = $project->content_calendar_entry_id;

        if ($project->brief) {
            $this->syncBriefFields();
        }
        $this->imagePrompt = (string) ($project->brief?->ai_generation_instructions ?: $project->topic ?: $project->title);
    }

    protected function syncBriefFields(): void
    {
        $brief = $this->project->brief()->first();
        if (! $brief) {
            return;
        }
        $this->briefKeyMessage = (string) ($brief->key_message ?? '');
        $this->briefCreativeDirection = (string) ($brief->creative_direction ?? '');
        $this->briefVisualMood = (string) ($brief->visual_mood ?? '');
        $this->briefTextOverlay = (string) ($brief->text_overlay ?? '');
        $this->briefCta = (string) ($brief->cta ?? '');
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = in_array($tab, ['copy', 'brief', 'images', 'carousel', 'storyboard'], true) ? $tab : 'copy';
    }

    public function generateCopy(ContentCopywritingService $copyService): void
    {
        Gate::authorize('update', $this->project);
        $this->errorMessage = null;

        try {
            $created = $copyService->generateVariations(
                $this->project,
                $this->variationType,
                $this->variationCount,
                $this->language,
                $this->copyInstructions ?: null,
                auth()->user()
            );
            $this->project->refresh();
            $this->dispatch('toast', type: 'success', message: 'Generated ' . count($created) . ' copy variation(s).');
        } catch (Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function selectVariation(int $variationId): void
    {
        Gate::authorize('update', $this->project);
        ContentStudioVariation::where('content_studio_project_id', $this->project->id)->update(['is_selected' => false]);
        $variation = ContentStudioVariation::where('content_studio_project_id', $this->project->id)->findOrFail($variationId);
        $variation->update(['is_selected' => true]);
        $this->project->update(['selected_variation_id' => $variation->id]);
        $this->dispatch('toast', type: 'success', message: 'Variation selected.');
    }

    public function transformVariation(int $variationId, string $action, ContentCopywritingService $copyService): void
    {
        Gate::authorize('update', $this->project);
        $this->errorMessage = null;
        $variation = ContentStudioVariation::where('content_studio_project_id', $this->project->id)->findOrFail($variationId);

        try {
            $copyService->transformVariation($variation, $action, null, auth()->user());
            $this->dispatch('toast', type: 'success', message: "Created '{$action}' variation.");
        } catch (Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function generateBrief(CreativeBriefService $briefService): void
    {
        Gate::authorize('update', $this->project);
        $this->errorMessage = null;

        try {
            $brief = $briefService->generateBrief($this->project, auth()->user());
            $this->project->refresh();
            $this->syncBriefFields();
            if (! empty($brief->ai_generation_instructions)) {
                $this->imagePrompt = (string) $brief->ai_generation_instructions;
            }
            $this->dispatch('toast', type: 'success', message: 'Creative brief generated.');
        } catch (Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function generatePinToPinPrompt(CreativeBriefService $briefService): void
    {
        Gate::authorize('update', $this->project);
        $this->errorMessage = null;

        try {
            $prompt = $briefService->generatePinToPinImagePrompt(
                $this->project,
                $this->imagePrompt ?: $this->project->topic,
                $this->aspectRatio ?: '1:1',
                auth()->user()
            );

            if ($prompt !== '') {
                $this->imagePrompt = $prompt;
                $this->dispatch('toast', type: 'success', message: 'Detailed pin-to-pin image prompt generated.');
            }
        } catch (Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function saveBrief(CreativeBriefService $briefService): void
    {
        Gate::authorize('update', $this->project);

        $briefService->upsertBrief($this->project, [
            'project_title' => $this->project->title,
            'key_message' => $this->briefKeyMessage,
            'creative_direction' => $this->briefCreativeDirection,
            'visual_mood' => $this->briefVisualMood,
            'text_overlay' => $this->briefTextOverlay,
            'cta' => $this->briefCta,
        ], auth()->user());

        $this->dispatch('toast', type: 'success', message: 'Creative brief saved.');
    }

    public function queueImageGeneration(ImageGenerationManager $manager): void
    {
        Gate::authorize('update', $this->project);
        $this->errorMessage = null;

        $this->validate([
            'imagePrompt' => ['required', 'string', 'min:5', 'max:2000'],
            'aspectRatio' => ['required', 'string', 'max:16'],
            'imageCount' => ['required', 'integer', 'min:1', 'max:4'],
        ]);

        $resolved = $manager->resolveConfiguration($this->project->organization);
        if (! $resolved['configured']) {
            $this->errorMessage = 'Image generation provider is not configured.';

            return;
        }

        GenerateImageAssetJob::dispatch($this->project->id, [
            'prompt' => $this->imagePrompt,
            'negative_prompt' => $this->negativePrompt ?: null,
            'aspect_ratio' => $this->aspectRatio,
            'count' => $this->imageCount,
        ], auth()->id());

        $this->dispatch('toast', type: 'success', message: 'Image generation job queued.');
    }

    public function generateCarouselOutline(CarouselStudioService $carouselService): void
    {
        Gate::authorize('update', $this->project);
        $this->errorMessage = null;

        try {
            $carouselService->generateOutlineWithAi($this->project, 5, auth()->user());
            $this->project->refresh();
            $this->dispatch('toast', type: 'success', message: 'Carousel outline generated.');
        } catch (Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function addCarouselSlide(CarouselStudioService $carouselService): void
    {
        Gate::authorize('update', $this->project);
        $carousel = $carouselService->getOrCreateCarousel($this->project);
        $carouselService->addSlide($carousel, ['headline' => 'New Slide', 'body_copy' => '']);
        $this->project->refresh();
    }

    public function deleteCarouselSlide(int $slideId, CarouselStudioService $carouselService): void
    {
        Gate::authorize('update', $this->project);
        $slide = ContentStudioCarouselSlide::where('brand_id', $this->project->brand_id)->findOrFail($slideId);
        $carouselService->deleteSlide($slide);
        $this->project->refresh();
    }

    public function generateStoryboard(StoryboardStudioService $storyboardService): void
    {
        Gate::authorize('update', $this->project);
        $this->errorMessage = null;

        try {
            $storyboardService->generateWithAi($this->project, 5, auth()->user());
            $this->project->refresh();
            $this->dispatch('toast', type: 'success', message: 'Reel script & storyboard generated.');
        } catch (Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function addStoryboardScene(StoryboardStudioService $storyboardService): void
    {
        Gate::authorize('update', $this->project);
        $sb = $storyboardService->getOrCreateStoryboard($this->project);
        $storyboardService->addScene($sb, ['duration_seconds' => 5, 'visual_description' => 'New scene description']);
        $this->project->refresh();
    }

    public function deleteStoryboardScene(int $sceneId, StoryboardStudioService $storyboardService): void
    {
        Gate::authorize('update', $this->project);
        $scene = ContentStudioStoryboardScene::where('brand_id', $this->project->brand_id)->findOrFail($sceneId);
        $storyboardService->deleteScene($scene);
        $this->project->refresh();
    }

    public function attachToCalendar(ContentStudioService $studioService): void
    {
        Gate::authorize('update', $this->project);
        if (! $this->attachCalendarEntryId) {
            $this->dispatch('toast', type: 'danger', message: 'Select a calendar entry first.');

            return;
        }

        $entry = ContentCalendarEntry::forBrand($this->project->brand)->findOrFail($this->attachCalendarEntryId);
        $studioService->attachToCalendarEntry($this->project, $entry, auth()->user());
        $this->project->refresh();
        $this->dispatch('toast', type: 'success', message: 'Creative package attached to calendar entry.');
    }

    public function render(ImageGenerationManager $imageManager)
    {
        $this->project->load([
            'brand',
            'calendarEntry',
            'variations',
            'brief.revisions',
            'assets',
            'carousel.slides',
            'storyboard.scenes',
        ]);

        return view('livewire.studio.content-studio-workspace', [
            'imageConfig' => $imageManager->resolveConfiguration($this->project->organization),
            'calendarEntries' => ContentCalendarEntry::forBrand($this->project->brand)
                ->where('planning_status', '!=', 'archived')
                ->latest('planned_publish_date')
                ->limit(30)
                ->get(),
        ]);
    }
}
