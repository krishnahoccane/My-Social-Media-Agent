<?php

namespace App\Services\Publishing;

use App\Enums\ApprovalStatus;
use App\Enums\PublishingDestinationStatus;
use App\Enums\PublishingJobStatus;
use App\Models\ApprovalSubmission;
use App\Models\ApprovalSubmissionSnapshot;
use App\Models\SocialAccount;
use App\Models\SocialPublishingDestination;
use App\Models\SocialPublishingJob;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class SocialPublishingService
{
    public function __construct(
        protected SocialPlatformManager $platformManager,
        protected SocialOAuthService $oAuthService
    ) {}

    /**
     * Schedule or immediately queue an approved submission to one or more brand social accounts.
     *
     * @param  list<int>  $socialAccountIds
     */
    public function createPublishingJob(
        ApprovalSubmission $submission,
        array $socialAccountIds,
        User $actor,
        ?Carbon $scheduledAtLocal = null,
        ?string $timezone = null
    ): SocialPublishingJob {
        $submission->refresh();
        if ($submission->status !== ApprovalStatus::Approved) {
            throw new InvalidArgumentException("Only Approved submissions can be published. Current status: {$submission->status->label()}.");
        }

        $snapshot = $submission->latestSnapshot()->first();
        if (! $snapshot) {
            throw new InvalidArgumentException('Approved submission has no immutable snapshot.');
        }

        if ($snapshot->brand_id !== $submission->brand_id) {
            throw new InvalidArgumentException('Snapshot brand mismatch.');
        }

        $socialAccountIds = array_values(array_unique(array_map('intval', $socialAccountIds)));
        if (empty($socialAccountIds)) {
            throw new InvalidArgumentException('Select at least one destination social account.');
        }

        $accounts = SocialAccount::where('brand_id', $submission->brand_id)
            ->where('organization_id', $submission->organization_id)
            ->whereIn('id', $socialAccountIds)
            ->get();

        if ($accounts->count() !== count($socialAccountIds)) {
            throw new InvalidArgumentException('One or more selected social accounts do not belong to the authorized brand.');
        }

        $tz = $timezone ?: ($submission->brand->timezone ?: 'UTC');
        $scheduledUtc = $scheduledAtLocal
            ? $scheduledAtLocal->copy()->setTimezone('UTC')
            : now('UTC');

        $isImmediate = $scheduledUtc->lte(now('UTC')->addMinute());

        // Validate every destination before creating records
        $preparedDestinations = [];
        foreach ($accounts as $account) {
            $this->oAuthService->ensurePublishable($account);
            $payload = $this->buildPayloadFromSnapshot($snapshot, $account);
            $mediaRefs = $snapshot->assets_snapshot ?? [];

            $this->platformManager->adapter($account->platform)->validatePayload($payload, $mediaRefs);

            $preparedDestinations[] = [
                'account' => $account,
                'payload' => $payload,
                'media_refs' => $mediaRefs,
            ];
        }

        return DB::transaction(function () use ($submission, $snapshot, $actor, $tz, $scheduledUtc, $isImmediate, $preparedDestinations): SocialPublishingJob {
            $jobStatus = $isImmediate ? PublishingJobStatus::Queued->value : PublishingJobStatus::Scheduled->value;
            $destStatus = $isImmediate ? PublishingDestinationStatus::Queued->value : PublishingDestinationStatus::Scheduled->value;

            $job = SocialPublishingJob::create([
                'organization_id' => $submission->organization_id,
                'brand_id' => $submission->brand_id,
                'approval_submission_id' => $submission->id,
                'approval_submission_snapshot_id' => $snapshot->id,
                'content_calendar_entry_id' => $submission->content_calendar_entry_id,
                'created_by_user_id' => $actor->id,
                'idempotency_key' => 'pubjob_' . $submission->id . '_' . $snapshot->id . '_' . Str::uuid(),
                'status' => $jobStatus,
                'timezone' => $tz,
                'scheduled_at_utc' => $scheduledUtc,
            ]);

            foreach ($preparedDestinations as $item) {
                $account = $item['account'];
                SocialPublishingDestination::create([
                    'social_publishing_job_id' => $job->id,
                    'organization_id' => $submission->organization_id,
                    'brand_id' => $submission->brand_id,
                    'social_account_id' => $account->id,
                    'platform' => $account->platform->value,
                    'idempotency_key' => 'pubdest_' . $job->id . '_' . $account->id . '_' . Str::random(12),
                    'status' => $destStatus,
                    'payload_json' => $item['payload'],
                    'media_references' => $item['media_refs'],
                    'timezone' => $tz,
                    'scheduled_at_utc' => $scheduledUtc,
                ]);
            }

            return $job->load('destinations.socialAccount');
        });
    }

    public function cancelJob(SocialPublishingJob $job): SocialPublishingJob
    {
        if ($job->status->isTerminal()) {
            throw new InvalidArgumentException("Cannot cancel publishing job in '{$job->status->label()}' status.");
        }

        return DB::transaction(function () use ($job): SocialPublishingJob {
            $job->update([
                'status' => PublishingJobStatus::Cancelled->value,
                'cancelled_at' => now(),
            ]);

            $job->destinations()
                ->whereIn('status', [
                    PublishingDestinationStatus::Scheduled->value,
                    PublishingDestinationStatus::Queued->value,
                ])
                ->update(['status' => PublishingDestinationStatus::Cancelled->value]);

            return $job->refresh();
        });
    }

    public function rescheduleJob(SocialPublishingJob $job, Carbon $newLocalTime, string $timezone): SocialPublishingJob
    {
        if (! in_array($job->status, [PublishingJobStatus::Scheduled, PublishingJobStatus::Queued], true)) {
            throw new InvalidArgumentException('Only scheduled or queued jobs can be rescheduled.');
        }

        $utc = $newLocalTime->copy()->setTimezone('UTC');
        $job->update([
            'timezone' => $timezone,
            'scheduled_at_utc' => $utc,
            'status' => PublishingJobStatus::Scheduled->value,
        ]);

        $job->destinations()
            ->whereIn('status', [PublishingDestinationStatus::Scheduled->value, PublishingDestinationStatus::Queued->value])
            ->update([
                'timezone' => $timezone,
                'scheduled_at_utc' => $utc,
                'status' => PublishingDestinationStatus::Scheduled->value,
            ]);

        return $job->refresh();
    }

    /**
     * Build platform-specific payload strictly from the immutable approved snapshot.
     *
     * @return array<string, mixed>
     */
    public function buildPayloadFromSnapshot(ApprovalSubmissionSnapshot $snapshot, SocialAccount $account): array
    {
        $hashtags = $snapshot->hashtags ? (' ' . implode(' ', $snapshot->hashtags)) : '';
        $baseCaption = trim((string) ($snapshot->caption ?? ''));
        $fullCaption = trim($baseCaption . $hashtags);

        return [
            'snapshot_id' => $snapshot->id,
            'snapshot_version' => $snapshot->version_number,
            'platform' => $account->platform->value,
            'headline' => $snapshot->headline,
            'caption' => $fullCaption,
            'cta' => $snapshot->cta,
            'hashtags' => $snapshot->hashtags ?? [],
            'carousel_slides' => $snapshot->carousel_snapshot ?? [],
        ];
    }
}
