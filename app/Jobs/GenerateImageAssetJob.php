<?php

namespace App\Jobs;

use App\Models\ContentStudioProject;
use App\Models\User;
use App\Notifications\ResearchNotification;
use App\Services\Studio\ImageGenerationManager;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class GenerateImageAssetJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    /**
     * @param  array<string, mixed>  $options
     */
    public function __construct(
        public readonly int $projectId,
        public readonly array $options,
        public readonly ?int $userId = null
    ) {}

    public function handle(ImageGenerationManager $manager): void
    {
        $project = ContentStudioProject::with('brand')->find($this->projectId);
        if (! $project) {
            return;
        }

        $actor = $this->userId ? User::find($this->userId) : null;

        try {
            $assets = $manager->generateForProject($project, $this->options, $actor);

            if ($actor) {
                $actor->notify(new ResearchNotification(
                    'studio_image_generated_' . $project->id,
                    "Images Generated: {$project->title}",
                    count($assets) . ' image asset(s) generated and queued for Google Drive archival.',
                    $project->brand_id,
                    route('studio.show', $project)
                ));
            }
        } catch (Throwable $e) {
            if ($actor) {
                $actor->notify(new ResearchNotification(
                    'studio_image_failed_' . $project->id,
                    "Image Generation Failed: {$project->title}",
                    $e->getMessage(),
                    $project->brand_id,
                    route('studio.show', $project)
                ));
            }

            throw $e;
        }
    }
}
