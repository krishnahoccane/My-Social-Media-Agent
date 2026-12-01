<?php

namespace App\Services\Content;

use App\Enums\ContentFormat;
use App\Enums\ContentObjective;
use App\Enums\ContentPlanningStatus;
use App\Enums\SocialPlatform;
use App\Models\ApprovalSubmission;
use App\Models\Brand;
use App\Models\ContentBatch;
use App\Models\ContentCalendarEntry;
use App\Models\ContentCalendarEntryRevision;
use App\Models\ContentPillar;
use App\Models\ContentStudioAsset;
use App\Models\ContentStudioProject;
use App\Models\SocialPublishingJob;
use App\Models\SocialPublishingMedia;
use App\Models\User;
use App\Services\Activity\ActivityLogger;
use App\Services\GoogleDrive\GoogleDriveService;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Throwable;

class ContentCalendarService
{
    public function __construct(
        protected ActivityLogger $activityLogger
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createEntry(Brand $brand, array $data, ?User $actor = null): ContentCalendarEntry
    {
        return DB::transaction(function () use ($brand, $data, $actor): ContentCalendarEntry {
            $platform = ($data['platform'] instanceof SocialPlatform)
                ? $data['platform']->value
                : SocialPlatform::from((string) $data['platform'])->value;

            $rawFormat = $data['content_format'] ?? ContentFormat::SingleImage;
            $format = ($rawFormat instanceof ContentFormat)
                ? $rawFormat->value
                : ContentFormat::from((string) $rawFormat)->value;

            $this->assertSupportedFormat($platform, $format);

            $pillarId = $this->validatePillarId($brand, $data['content_pillar_id'] ?? null);
            $batchId = $this->validateBatchId($brand, $data['content_batch_id'] ?? null);

            $timezone = (string) ($data['timezone'] ?? $brand->timezone ?? 'UTC');
            $publishDate = (string) $data['planned_publish_date'];
            $publishTime = (string) ($data['planned_publish_time'] ?? '09:00');
            $scheduledAtUtc = Carbon::parse("{$publishDate} {$publishTime}", $timezone)->utc();

            $rawObjective = $data['primary_objective'] ?? ContentObjective::BrandAwareness;
            $objective = ($rawObjective instanceof ContentObjective)
                ? $rawObjective->value
                : ContentObjective::from((string) $rawObjective)->value;

            $rawStatus = $data['planning_status'] ?? ContentPlanningStatus::Planned;
            $status = ($rawStatus instanceof ContentPlanningStatus)
                ? $rawStatus->value
                : ContentPlanningStatus::from((string) $rawStatus)->value;

            $entry = ContentCalendarEntry::create([
                'organization_id' => $brand->organization_id,
                'brand_id' => $brand->id,
                'content_batch_id' => $batchId,
                'content_pillar_id' => $pillarId,
                'social_account_id' => $data['social_account_id'] ?? null,
                'title' => $data['title'],
                'content_idea' => $data['content_idea'] ?? null,
                'creative_brief' => $data['creative_brief'] ?? null,
                'primary_objective' => $objective,
                'secondary_objectives' => $data['secondary_objectives'] ?? [],
                'target_audience' => $data['target_audience'] ?? null,
                'platform' => $platform,
                'content_format' => $format,
                'planned_publish_date' => $publishDate,
                'planned_publish_time' => $publishTime,
                'timezone' => $timezone,
                'scheduled_at_utc' => $scheduledAtUtc,
                'campaign_name' => $data['campaign_name'] ?? null,
                'research_reference_ids' => $data['research_reference_ids'] ?? [],
                'hashtag_direction' => $data['hashtag_direction'] ?? null,
                'cta_direction' => $data['cta_direction'] ?? null,
                'creative_requirements' => $data['creative_requirements'] ?? null,
                'strategic_reason' => $data['strategic_reason'] ?? null,
                'priority' => $data['priority'] ?? 'medium',
                'planning_status' => $status,
                'revision_number' => 1,
                'created_by_user_id' => $actor?->id,
                'updated_by_user_id' => $actor?->id,
            ]);

            $this->recordRevision($entry, $actor, 'Initial planned entry');

            $this->activityLogger->log(
                $brand->organization_id,
                'content.entry_created',
                "Planned \"{$entry->title}\" for {$entry->platform->label()}.",
                $actor,
                $brand,
                $entry
            );

            return $entry->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateEntry(
        ContentCalendarEntry $entry,
        array $data,
        ?User $actor = null,
        string $changeSummary = 'Updated entry'
    ): ContentCalendarEntry {
        return DB::transaction(function () use ($entry, $data, $actor, $changeSummary): ContentCalendarEntry {
            $brand = $entry->brand;

            $platform = isset($data['platform'])
                ? ($data['platform'] instanceof SocialPlatform ? $data['platform']->value : SocialPlatform::from((string) $data['platform'])->value)
                : $entry->platform->value;

            $format = isset($data['content_format'])
                ? ($data['content_format'] instanceof ContentFormat ? $data['content_format']->value : ContentFormat::from((string) $data['content_format'])->value)
                : $entry->content_format->value;

            $this->assertSupportedFormat($platform, $format);

            $pillarId = array_key_exists('content_pillar_id', $data)
                ? $this->validatePillarId($brand, $data['content_pillar_id'])
                : $entry->content_pillar_id;

            $batchId = array_key_exists('content_batch_id', $data)
                ? $this->validateBatchId($brand, $data['content_batch_id'])
                : $entry->content_batch_id;

            $timezone = (string) ($data['timezone'] ?? $entry->timezone ?? 'UTC');
            $publishDate = (string) ($data['planned_publish_date'] ?? $entry->planned_publish_date->toDateString());
            $publishTime = (string) ($data['planned_publish_time'] ?? $entry->planned_publish_time);
            $scheduledAtUtc = Carbon::parse("{$publishDate} {$publishTime}", $timezone)->utc();

            $nextRevision = $entry->revision_number + 1;

            $entry->update([
                'content_batch_id' => $batchId,
                'content_pillar_id' => $pillarId,
                'title' => $data['title'] ?? $entry->title,
                'content_idea' => $data['content_idea'] ?? $entry->content_idea,
                'creative_brief' => $data['creative_brief'] ?? $entry->creative_brief,
                'primary_objective' => $data['primary_objective'] ?? $entry->primary_objective->value,
                'target_audience' => $data['target_audience'] ?? $entry->target_audience,
                'platform' => $platform,
                'content_format' => $format,
                'planned_publish_date' => $publishDate,
                'planned_publish_time' => $publishTime,
                'timezone' => $timezone,
                'scheduled_at_utc' => $scheduledAtUtc,
                'hashtag_direction' => $data['hashtag_direction'] ?? $entry->hashtag_direction,
                'cta_direction' => $data['cta_direction'] ?? $entry->cta_direction,
                'strategic_reason' => $data['strategic_reason'] ?? $entry->strategic_reason,
                'priority' => $data['priority'] ?? $entry->priority,
                'planning_status' => $data['planning_status'] ?? $entry->planning_status->value,
                'revision_number' => $nextRevision,
                'updated_by_user_id' => $actor?->id,
            ]);

            $this->recordRevision($entry, $actor, $changeSummary);

            return $entry->refresh();
        });
    }

    public function rescheduleEntry(
        ContentCalendarEntry $entry,
        string $newDate,
        ?string $newTime = null,
        ?User $actor = null
    ): ContentCalendarEntry {
        return $this->updateEntry($entry, [
            'planned_publish_date' => $newDate,
            'planned_publish_time' => $newTime ?? $entry->planned_publish_time,
        ], $actor, "Rescheduled to {$newDate}");
    }

    public function duplicateEntry(ContentCalendarEntry $entry, ?User $actor = null): ContentCalendarEntry
    {
        return $this->createEntry($entry->brand, [
            'content_batch_id' => $entry->content_batch_id,
            'content_pillar_id' => $entry->content_pillar_id,
            'title' => $entry->title . ' (Copy)',
            'content_idea' => $entry->content_idea,
            'creative_brief' => $entry->creative_brief,
            'primary_objective' => $entry->primary_objective->value,
            'target_audience' => $entry->target_audience,
            'platform' => $entry->platform->value,
            'content_format' => $entry->content_format->value,
            'planned_publish_date' => $entry->planned_publish_date->toDateString(),
            'planned_publish_time' => $entry->planned_publish_time,
            'timezone' => $entry->timezone,
            'hashtag_direction' => $entry->hashtag_direction,
            'cta_direction' => $entry->cta_direction,
            'strategic_reason' => $entry->strategic_reason,
            'priority' => $entry->priority,
            'planning_status' => ContentPlanningStatus::Idea->value,
        ], $actor);
    }

    public function restoreRevision(
        ContentCalendarEntry $entry,
        ContentCalendarEntryRevision $revision,
        ?User $actor = null
    ): ContentCalendarEntry {
        if ($revision->content_calendar_entry_id !== $entry->id) {
            throw new InvalidArgumentException('Revision does not belong to this entry.');
        }

        $snap = $revision->snapshot;

        return $this->updateEntry($entry, [
            'title' => $snap['title'] ?? $entry->title,
            'content_idea' => $snap['content_idea'] ?? null,
            'creative_brief' => $snap['creative_brief'] ?? null,
            'platform' => $snap['platform'] ?? $entry->platform->value,
            'content_format' => $snap['content_format'] ?? $entry->content_format->value,
            'planned_publish_date' => $snap['planned_publish_date'] ?? $entry->planned_publish_date->toDateString(),
            'planned_publish_time' => $snap['planned_publish_time'] ?? $entry->planned_publish_time,
            'planning_status' => $snap['planning_status'] ?? $entry->planning_status->value,
        ], $actor, "Restored from revision #{$revision->revision_number}");
    }

    protected function assertSupportedFormat(string $platform, string $format): void
    {
        $supported = ContentFormat::supportedForPlatform($platform);
        if (! in_array($format, $supported, true)) {
            throw new InvalidArgumentException("Content format '{$format}' is not supported for platform '{$platform}'.");
        }
    }

    protected function validatePillarId(Brand $brand, mixed $pillarId): ?int
    {
        if (! $pillarId) {
            return null;
        }

        $pillar = ContentPillar::forBrand($brand)->find((int) $pillarId);
        if (! $pillar) {
            throw new InvalidArgumentException('Selected content pillar does not belong to this brand.');
        }

        return $pillar->id;
    }

    protected function validateBatchId(Brand $brand, mixed $batchId): ?int
    {
        if (! $batchId) {
            return null;
        }

        $batch = ContentBatch::forBrand($brand)->find((int) $batchId);
        if (! $batch) {
            throw new InvalidArgumentException('Selected content batch does not belong to this brand.');
        }

        return $batch->id;
    }

    /**
     * @return array{studio_projects: int, assets_and_images: int, scheduled_posts: int, drive_files: int}
     */
    public function connectedDeletionCounts(ContentCalendarEntry $entry): array
    {
        $related = $this->resolveConnectedRecords($entry);

        return [
            'studio_projects' => $related['projects']->count(),
            'assets_and_images' => $related['assets']->count(),
            'scheduled_posts' => $related['publishingJobs']->count(),
            'drive_files' => count($related['driveFileIds']),
        ];
    }

    /**
     * @param  array{
     *   delete_studio_projects?: bool,
     *   delete_assets_and_images?: bool,
     *   delete_scheduled_posts?: bool,
     *   delete_drive_files?: bool
     * }  $options
     */
    public function deleteEntryWithConnected(ContentCalendarEntry $entry, array $options = [], ?User $actor = null): void
    {
        $deleteProjects = (bool) ($options['delete_studio_projects'] ?? false);
        $deleteAssets = (bool) ($options['delete_assets_and_images'] ?? false);
        $deletePosts = (bool) ($options['delete_scheduled_posts'] ?? false);
        $deleteDriveFiles = (bool) ($options['delete_drive_files'] ?? false);

        $related = $this->resolveConnectedRecords($entry);
        $organization = $entry->brand()->with('organization.googleDriveConnection')->first()?->organization;

        if ($deleteDriveFiles && $organization && $related['driveFileIds'] !== []) {
            $driveService = app(GoogleDriveService::class);
            foreach ($related['driveFileIds'] as $fileId) {
                try {
                    $driveService->deleteFile($organization, $fileId);
                } catch (Throwable) {
                    // Continue cleanup if an archived Drive file was already removed externally.
                }
            }
        }

        DB::transaction(function () use ($entry, $related, $deleteProjects, $deleteAssets, $deletePosts, $actor): void {
            if ($deleteAssets) {
                $projectIds = $related['projects']->pluck('id')->all();
                if ($projectIds !== []) {
                    ContentStudioProject::whereIn('id', $projectIds)->update(['primary_asset_id' => null]);
                }

                foreach ($related['assets'] as $asset) {
                    if ($asset->temp_local_path) {
                        Storage::disk('local')->delete($asset->temp_local_path);
                    }
                    $asset->delete();
                }

                foreach ($related['publishingMedia'] as $media) {
                    if ($media->temp_local_path) {
                        Storage::disk('local')->delete($media->temp_local_path);
                    }
                    $media->delete();
                }
            }

            if ($deleteProjects) {
                $projectIds = $related['projects']->pluck('id')->all();
                if (! $deleteAssets && $projectIds !== []) {
                    ContentStudioAsset::whereIn('content_studio_project_id', $projectIds)
                        ->update(['content_studio_project_id' => null]);
                }

                foreach ($related['projects'] as $project) {
                    $project->delete();
                }
            } elseif ($related['projects']->isNotEmpty()) {
                ContentStudioProject::whereIn('id', $related['projects']->pluck('id')->all())
                    ->update(['content_calendar_entry_id' => null]);
            }

            if ($deletePosts) {
                foreach ($related['publishingJobs'] as $job) {
                    $destIds = $job->destinations()->pluck('id')->all();
                    if ($destIds !== []) {
                        SocialPublishingMedia::whereIn('social_publishing_destination_id', $destIds)->delete();
                        $job->destinations()->delete();
                    }
                    $job->delete();
                }

                foreach ($related['submissions'] as $submission) {
                    $submission->delete();
                }
            } else {
                if ($related['publishingJobs']->isNotEmpty()) {
                    SocialPublishingJob::whereIn('id', $related['publishingJobs']->pluck('id')->all())
                        ->update(['content_calendar_entry_id' => null]);
                }
                if ($related['submissions']->isNotEmpty()) {
                    ApprovalSubmission::whereIn('id', $related['submissions']->pluck('id')->all())
                        ->update(['content_calendar_entry_id' => null]);
                }
            }

            $title = $entry->title;
            $brand = $entry->brand;
            $entry->delete();

            if ($brand) {
                $this->activityLogger->log(
                    $brand->organization,
                    'content_calendar.deleted',
                    "Deleted calendar entry '{$title}'.",
                    $actor,
                    $brand,
                    $entry
                );
            }
        });
    }

    /**
     * @return array{
     *   projects: Collection<int, ContentStudioProject>,
     *   assets: Collection<int, ContentStudioAsset>,
     *   submissions: Collection<int, ApprovalSubmission>,
     *   publishingJobs: Collection<int, SocialPublishingJob>,
     *   publishingMedia: Collection<int, SocialPublishingMedia>,
     *   driveFileIds: list<string>
     * }
     */
    protected function resolveConnectedRecords(ContentCalendarEntry $entry): array
    {
        $projects = ContentStudioProject::where('content_calendar_entry_id', $entry->id)->get();
        $projectIds = $projects->pluck('id')->all();

        $assets = $projectIds !== []
            ? ContentStudioAsset::whereIn('content_studio_project_id', $projectIds)->get()
            : collect();

        $submissions = ApprovalSubmission::where('content_calendar_entry_id', $entry->id)->get();
        $submissionIds = $submissions->pluck('id')->all();

        $publishingJobs = SocialPublishingJob::where(function ($q) use ($entry, $submissionIds): void {
            $q->where('content_calendar_entry_id', $entry->id);
            if ($submissionIds !== []) {
                $q->orWhereIn('approval_submission_id', $submissionIds);
            }
        })->with('destinations')->get();

        $destinationIds = $publishingJobs
            ->flatMap(fn (SocialPublishingJob $job) => $job->destinations->pluck('id'))
            ->unique()
            ->values()
            ->all();

        $publishingMedia = $destinationIds !== []
            ? SocialPublishingMedia::whereIn('social_publishing_destination_id', $destinationIds)->get()
            : collect();

        $driveFileIds = $assets->pluck('drive_file_id')
            ->merge($publishingMedia->pluck('drive_file_id'))
            ->filter(fn ($id) => is_string($id) && $id !== '')
            ->unique()
            ->values()
            ->all();

        return [
            'projects' => $projects,
            'assets' => $assets,
            'submissions' => $submissions,
            'publishingJobs' => $publishingJobs,
            'publishingMedia' => $publishingMedia,
            'driveFileIds' => $driveFileIds,
        ];
    }

    protected function recordRevision(ContentCalendarEntry $entry, ?User $actor, string $summary): void
    {
        ContentCalendarEntryRevision::create([
            'content_calendar_entry_id' => $entry->id,
            'organization_id' => $entry->organization_id,
            'brand_id' => $entry->brand_id,
            'revision_number' => $entry->revision_number,
            'snapshot' => [
                'title' => $entry->title,
                'content_idea' => $entry->content_idea,
                'creative_brief' => $entry->creative_brief,
                'platform' => $entry->platform->value,
                'content_format' => $entry->content_format->value,
                'planned_publish_date' => $entry->planned_publish_date->toDateString(),
                'planned_publish_time' => $entry->planned_publish_time,
                'planning_status' => $entry->planning_status->value,
            ],
            'change_summary' => $summary,
            'changed_by_user_id' => $actor?->id,
            'created_at' => now(),
        ]);
    }
}
