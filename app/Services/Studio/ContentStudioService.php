<?php

namespace App\Services\Studio;

use App\Enums\ContentFormat;
use App\Enums\ContentObjective;
use App\Enums\SocialPlatform;
use App\Enums\StudioProjectStatus;
use App\Models\Brand;
use App\Models\ContentCalendarEntry;
use App\Models\ContentStudioProject;
use App\Models\User;
use App\Services\Activity\ActivityLogger;
use App\Services\Content\ContentCalendarService;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ContentStudioService
{
    public function __construct(
        protected ActivityLogger $activityLogger,
        protected ContentCalendarService $calendarService
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createProject(Brand $brand, array $data, ?User $actor = null): ContentStudioProject
    {
        return DB::transaction(function () use ($brand, $data, $actor): ContentStudioProject {
            $platform = ($data['platform'] instanceof SocialPlatform)
                ? $data['platform']->value
                : SocialPlatform::from((string) $data['platform'])->value;

            $rawFormat = $data['content_format'] ?? ContentFormat::SingleImage;
            $format = ($rawFormat instanceof ContentFormat)
                ? $rawFormat->value
                : ContentFormat::from((string) $rawFormat)->value;

            $rawObjective = $data['objective'] ?? ContentObjective::BrandAwareness;
            $objective = ($rawObjective instanceof ContentObjective)
                ? $rawObjective->value
                : ContentObjective::from((string) $rawObjective)->value;

            $project = ContentStudioProject::create([
                'organization_id' => $brand->organization_id,
                'brand_id' => $brand->id,
                'content_calendar_entry_id' => $data['content_calendar_entry_id'] ?? null,
                'created_by_user_id' => $actor?->id,
                'updated_by_user_id' => $actor?->id,
                'title' => $data['title'],
                'topic' => $data['topic'] ?? null,
                'platform' => $platform,
                'content_format' => $format,
                'objective' => $objective,
                'target_audience' => $data['target_audience'] ?? $brand->target_audience,
                'status' => StudioProjectStatus::Draft->value,
                'current_version' => 1,
            ]);

            $this->activityLogger->log(
                $brand->organization_id,
                'studio.project_created',
                "Created Content Studio project \"{$project->title}\".",
                $actor,
                $brand,
                $project
            );

            return $project;
        });
    }

    public function createFromCalendarEntry(ContentCalendarEntry $entry, ?User $actor = null): ContentStudioProject
    {
        $existing = ContentStudioProject::forBrand($entry->brand)
            ->where('content_calendar_entry_id', $entry->id)
            ->first();

        if ($existing) {
            return $existing;
        }

        return $this->createProject($entry->brand, [
            'content_calendar_entry_id' => $entry->id,
            'title' => $entry->title,
            'topic' => $entry->content_idea ?: $entry->creative_brief,
            'platform' => $entry->platform,
            'content_format' => $entry->content_format,
            'objective' => $entry->primary_objective,
            'target_audience' => $entry->target_audience,
        ], $actor);
    }

    public function attachToCalendarEntry(
        ContentStudioProject $project,
        ContentCalendarEntry $entry,
        ?User $actor = null
    ): ContentCalendarEntry {
        if ($entry->brand_id !== $project->brand_id || $entry->organization_id !== $project->organization_id) {
            throw new InvalidArgumentException('Calendar entry does not belong to the same brand.');
        }

        return DB::transaction(function () use ($project, $entry, $actor): ContentCalendarEntry {
            $selectedVariation = $project->variations()->where('is_selected', true)->first()
                ?? $project->variations()->first();

            $brief = $project->brief;

            $updated = $this->calendarService->updateEntry($entry, [
                'creative_brief' => $brief?->creative_direction ?: $entry->creative_brief,
                'content_idea' => $selectedVariation?->primary_text ?: $entry->content_idea,
                'cta_direction' => $selectedVariation?->cta ?: $entry->cta_direction,
                'hashtag_direction' => $selectedVariation && ! empty($selectedVariation->hashtags)
                    ? implode(' ', $selectedVariation->hashtags)
                    : $entry->hashtag_direction,
            ], $actor, "Attached Content Studio project #{$project->id}");

            $project->update([
                'content_calendar_entry_id' => $entry->id,
                'attached_to_calendar_at' => now(),
                'status' => StudioProjectStatus::ReadyForReview->value,
                'updated_by_user_id' => $actor?->id,
            ]);

            $this->activityLogger->log(
                $project->organization_id,
                'studio.attached_to_calendar',
                "Attached studio project \"{$project->title}\" to calendar entry \"{$entry->title}\".",
                $actor,
                $project->brand,
                $project
            );

            return $updated;
        });
    }
}
