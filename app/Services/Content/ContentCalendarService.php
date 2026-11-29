<?php

namespace App\Services\Content;

use App\Enums\ContentFormat;
use App\Enums\ContentObjective;
use App\Enums\ContentPlanningStatus;
use App\Enums\SocialPlatform;
use App\Models\Brand;
use App\Models\ContentBatch;
use App\Models\ContentCalendarEntry;
use App\Models\ContentCalendarEntryRevision;
use App\Models\ContentPillar;
use App\Models\User;
use App\Services\Activity\ActivityLogger;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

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
