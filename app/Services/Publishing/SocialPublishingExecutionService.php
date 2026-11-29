<?php

namespace App\Services\Publishing;

use App\Enums\ApprovalStatus;
use App\Enums\ConnectionStatus;
use App\Enums\PublishingDestinationStatus;
use App\Enums\PublishingJobStatus;
use App\Models\SocialPlatformAppSetting;
use App\Models\SocialPublishingAttempt;
use App\Models\SocialPublishingDestination;
use App\Models\SocialPublishingJob;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class SocialPublishingExecutionService
{
    public function __construct(
        protected SocialPlatformManager $platformManager,
        protected SocialOAuthService $oAuthService,
        protected SocialMediaPreparationService $mediaService
    ) {}

    public function executeDestination(SocialPublishingDestination $destination): SocialPublishingDestination
    {
        $claimed = DB::transaction(function () use ($destination): ?SocialPublishingDestination {
            /** @var ?SocialPublishingDestination $locked */
            $locked = SocialPublishingDestination::whereKey($destination->id)->lockForUpdate()->first();
            if (! $locked) {
                return null;
            }

            if (in_array($locked->status, [
                PublishingDestinationStatus::Published,
                PublishingDestinationStatus::Cancelled,
                PublishingDestinationStatus::Publishing,
            ], true)) {
                return null;
            }

            $locked->update(['status' => PublishingDestinationStatus::Publishing->value]);

            return $locked;
        });

        if (! $claimed) {
            return $destination->refresh();
        }

        $job = $claimed->job()->with(['approvalSubmission', 'snapshot'])->firstOrFail();

        // Revalidate approval immediately before calling platform API
        $submission = $job->approvalSubmission;
        if (! $submission || $submission->status !== ApprovalStatus::Approved) {
            $claimed->update([
                'status' => PublishingDestinationStatus::Blocked->value,
                'last_error_category' => 'approval_revoked',
                'last_error' => 'Publishing blocked because the approval submission is no longer Approved.',
            ]);
            $this->recalculateJobStatus($job);

            return $claimed->refresh();
        }

        $account = $claimed->socialAccount;
        $startedAt = now();
        $attemptNumber = ((int) $claimed->attempts()->max('attempt_number')) + 1;
        $correlationId = (string) Str::uuid();

        try {
            $this->oAuthService->ensurePublishable($account);
            $app = SocialPlatformAppSetting::where('platform', $account->platform->value)->first()
                ?? new SocialPlatformAppSetting(['platform' => $account->platform->value, 'max_retries' => 3]);

            $mediaUrls = $this->mediaService->prepareForDestination($claimed);
            $adapter = $this->platformManager->adapter($account->platform);

            $result = $adapter->publish($account->fresh(), $app, $claimed->payload_json, $mediaUrls);
            $durationMs = (int) $startedAt->diffInMilliseconds(now());

            $destStatus = $result['status'] === 'awaiting_platform_processing'
                ? PublishingDestinationStatus::AwaitingPlatformProcessing
                : PublishingDestinationStatus::Published;

            SocialPublishingAttempt::create([
                'social_publishing_destination_id' => $claimed->id,
                'organization_id' => $claimed->organization_id,
                'brand_id' => $claimed->brand_id,
                'attempt_number' => $attemptNumber,
                'correlation_id' => $correlationId,
                'started_at' => $startedAt,
                'completed_at' => now(),
                'duration_ms' => $durationMs,
                'status' => $destStatus === PublishingDestinationStatus::Published ? 'succeeded' : 'awaiting_processing',
                'http_status' => $result['http_status'] ?? 200,
                'sanitized_response' => $result['sanitized_response'] ?? [],
            ]);

            $claimed->update([
                'status' => $destStatus->value,
                'remote_container_id' => $result['remote_container_id'] ?? null,
                'platform_post_id' => $result['platform_post_id'] ?? null,
                'platform_permalink' => $result['platform_permalink'] ?? null,
                'published_at' => $destStatus === PublishingDestinationStatus::Published ? now() : null,
                'last_error' => null,
                'last_error_category' => null,
            ]);

            if ($destStatus === PublishingDestinationStatus::Published) {
                $account->update(['last_published_at' => now()]);
                $this->mediaService->cleanupDestinationMedia($claimed);
            }
        } catch (Throwable $e) {
            $durationMs = (int) $startedAt->diffInMilliseconds(now());
            [$category, $retryDecision, $destStatus] = $this->classifyFailure($e->getMessage());

            SocialPublishingAttempt::create([
                'social_publishing_destination_id' => $claimed->id,
                'organization_id' => $claimed->organization_id,
                'brand_id' => $claimed->brand_id,
                'attempt_number' => $attemptNumber,
                'correlation_id' => $correlationId,
                'started_at' => $startedAt,
                'completed_at' => now(),
                'duration_ms' => $durationMs,
                'status' => $destStatus === PublishingDestinationStatus::Uncertain ? 'uncertain' : 'failed',
                'error_category' => $category,
                'retry_decision' => $retryDecision,
                'error_message' => $e->getMessage(),
            ]);

            $claimed->update([
                'status' => $destStatus->value,
                'retry_count' => $claimed->retry_count + 1,
                'last_error_category' => $category,
                'last_error' => $e->getMessage(),
            ]);

            if ($category === 'auth_failure') {
                $account->update([
                    'status' => ConnectionStatus::ReconnectRequired->value,
                    'last_error' => $e->getMessage(),
                ]);
            }
        }

        $this->recalculateJobStatus($job);

        return $claimed->refresh();
    }

    public function reconcileAwaitingDestination(SocialPublishingDestination $destination): SocialPublishingDestination
    {
        if ($destination->status !== PublishingDestinationStatus::AwaitingPlatformProcessing || ! $destination->remote_container_id) {
            return $destination;
        }

        $account = $destination->socialAccount;
        $app = SocialPlatformAppSetting::where('platform', $account->platform->value)->first()
            ?? new SocialPlatformAppSetting(['platform' => $account->platform->value]);

        $res = $this->platformManager->adapter($account->platform)->checkPublishingStatus(
            $account,
            $app,
            $destination->remote_container_id
        );

        if ($res['status'] === 'published') {
            $destination->update([
                'status' => PublishingDestinationStatus::Published->value,
                'platform_post_id' => $res['platform_post_id'],
                'platform_permalink' => $res['platform_permalink'],
                'published_at' => now(),
            ]);
            $account->update(['last_published_at' => now()]);
            $this->mediaService->cleanupDestinationMedia($destination);
            $this->recalculateJobStatus($destination->job);
        } elseif ($res['status'] === 'failed') {
            $destination->update([
                'status' => PublishingDestinationStatus::Failed->value,
                'last_error' => 'Remote platform media container processing failed.',
            ]);
            $this->recalculateJobStatus($destination->job);
        }

        return $destination->refresh();
    }

    public function recalculateJobStatus(SocialPublishingJob $job): void
    {
        $statuses = $job->destinations()->pluck('status')->map(fn ($s) => $s instanceof PublishingDestinationStatus ? $s : PublishingDestinationStatus::from((string) $s));

        if ($statuses->isEmpty()) {
            return;
        }

        $publishedCount = $statuses->filter(fn ($s) => $s === PublishingDestinationStatus::Published)->count();
        $total = $statuses->count();

        if ($publishedCount === $total) {
            $job->update([
                'status' => PublishingJobStatus::Published->value,
                'published_at' => now(),
            ]);

            return;
        }

        if ($publishedCount > 0) {
            $job->update(['status' => PublishingJobStatus::PartiallyPublished->value]);

            return;
        }

        if ($statuses->contains(PublishingDestinationStatus::AwaitingPlatformProcessing)) {
            $job->update(['status' => PublishingJobStatus::AwaitingPlatformProcessing->value]);

            return;
        }

        if ($statuses->contains(PublishingDestinationStatus::Blocked)) {
            $job->update(['status' => PublishingJobStatus::Blocked->value]);

            return;
        }

        if ($statuses->contains(PublishingDestinationStatus::NeedsReconnection)) {
            $job->update(['status' => PublishingJobStatus::NeedsReconnection->value]);

            return;
        }

        if ($statuses->every(fn ($s) => $s === PublishingDestinationStatus::Cancelled)) {
            $job->update(['status' => PublishingJobStatus::Cancelled->value]);

            return;
        }

        if ($statuses->contains(PublishingDestinationStatus::Failed) || $statuses->contains(PublishingDestinationStatus::Uncertain)) {
            $job->update(['status' => PublishingJobStatus::Failed->value]);
        }
    }

    /**
     * @return array{0: string, 1: string, 2: PublishingDestinationStatus}
     */
    protected function classifyFailure(string $message): array
    {
        $lower = strtolower($message);

        if (str_contains($lower, 'timeout') || str_contains($lower, 'timed out')) {
            return ['ambiguous_timeout', 'manual_reconcile', PublishingDestinationStatus::Uncertain];
        }

        if (str_contains($lower, '401') || str_contains($lower, 'token') || str_contains($lower, 'reconnect') || str_contains($lower, 'unauthorized')) {
            return ['auth_failure', 'stop', PublishingDestinationStatus::NeedsReconnection];
        }

        if (str_contains($lower, '429') || str_contains($lower, 'rate limit')) {
            return ['rate_limit', 'retry', PublishingDestinationStatus::Failed];
        }

        if (str_contains($lower, '500') || str_contains($lower, '502') || str_contains($lower, '503')) {
            return ['transient_outage', 'retry', PublishingDestinationStatus::Failed];
        }

        if (str_contains($lower, 'mime') || str_contains($lower, 'media') || str_contains($lower, 'image') || str_contains($lower, 'video')) {
            return ['invalid_media', 'stop', PublishingDestinationStatus::Failed];
        }

        return ['platform_error', 'retry', PublishingDestinationStatus::Failed];
    }
}
