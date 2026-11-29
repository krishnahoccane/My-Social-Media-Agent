<?php

namespace App\Services\Approval;

use App\Enums\ApprovalStatus;
use App\Models\ApprovalSubmission;
use App\Models\ApprovalSubmissionSnapshot;
use App\Models\Brand;
use App\Models\ContentCalendarEntry;
use App\Models\ContentStudioProject;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ApprovalSubmissionService
{
    public function __construct(
        protected ApprovalWorkflowService $workflowService,
        protected ApprovalAssignmentService $assignmentService,
        protected ApprovalAuditService $auditService
    ) {}

    /**
     * @param  array<string, mixed>  $options
     */
    public function submitFromCalendarEntry(
        ContentCalendarEntry $entry,
        User $submitter,
        ?int $workflowId = null,
        array $options = []
    ): ApprovalSubmission {
        $brand = $entry->brand()->with('organization')->firstOrFail();
        $project = $entry->studioProjects()->latest('id')->first();

        return $this->createSubmission(
            brand: $brand,
            entry: $entry,
            project: $project,
            submitter: $submitter,
            workflowId: $workflowId,
            options: $options
        );
    }

    /**
     * @param  array<string, mixed>  $options
     */
    public function submitFromStudioProject(
        ContentStudioProject $project,
        User $submitter,
        ?int $workflowId = null,
        array $options = []
    ): ApprovalSubmission {
        $brand = $project->brand()->with('organization')->firstOrFail();
        $entry = $project->calendarEntry;

        return $this->createSubmission(
            brand: $brand,
            entry: $entry,
            project: $project,
            submitter: $submitter,
            workflowId: $workflowId,
            options: $options
        );
    }

    /**
     * @param  array<string, mixed>  $options
     */
    protected function createSubmission(
        Brand $brand,
        ?ContentCalendarEntry $entry,
        ?ContentStudioProject $project,
        User $submitter,
        ?int $workflowId,
        array $options
    ): ApprovalSubmission {
        if (! $entry && ! $project) {
            throw new InvalidArgumentException('A calendar entry or Content Studio project is required to submit for approval.');
        }

        if ($entry && $entry->brand_id !== $brand->id) {
            throw new InvalidArgumentException('Calendar entry does not belong to the target brand.');
        }

        if ($project && $project->brand_id !== $brand->id) {
            throw new InvalidArgumentException('Content Studio project does not belong to the target brand.');
        }

        // Prevent duplicate active submissions
        $activeStatuses = [
            ApprovalStatus::Submitted->value,
            ApprovalStatus::InReview->value,
            ApprovalStatus::RevisionRequested->value,
            ApprovalStatus::Resubmitted->value,
        ];

        $duplicateQuery = ApprovalSubmission::where('brand_id', $brand->id)
            ->whereIn('status', $activeStatuses)
            ->where(function ($q) use ($entry, $project): void {
                if ($entry) {
                    $q->orWhere('content_calendar_entry_id', $entry->id);
                }
                if ($project) {
                    $q->orWhere('content_studio_project_id', $project->id);
                }
            });

        if ($duplicateQuery->exists()) {
            throw new InvalidArgumentException('An active approval submission already exists for this content item.');
        }

        $payload = $this->assembleSnapshotPayload($brand, $entry, $project);
        $this->validateRequirements($brand, $payload['content_format'], $payload);

        $workflow = $this->workflowService->resolveWorkflowForBrand($brand, $workflowId);

        return DB::transaction(function () use ($brand, $entry, $project, $submitter, $workflow, $payload, $options): ApprovalSubmission {
            $nextNumber = ((int) ApprovalSubmission::where('brand_id', $brand->id)->max('submission_number')) + 1;
            $firstStageOrder = (int) ($workflow->stages()->min('stage_order') ?? 1);

            $dueAt = $options['due_at'] ?? ($entry?->batch?->initial_approval_ends_at
                ? \Carbon\Carbon::parse($entry->batch->initial_approval_ends_at, $brand->timezone ?: 'UTC')->endOfDay()->utc()
                : now()->addDays(2));

            $submission = ApprovalSubmission::create([
                'organization_id' => $brand->organization_id,
                'brand_id' => $brand->id,
                'approval_workflow_id' => $workflow->id,
                'content_calendar_entry_id' => $entry?->id,
                'content_studio_project_id' => $project?->id,
                'content_batch_id' => $entry?->content_batch_id,
                'submission_number' => $nextNumber,
                'title' => $payload['title'],
                'platform' => $payload['platform'],
                'content_format' => $payload['content_format'],
                'status' => ApprovalStatus::Submitted->value,
                'current_stage_order' => $firstStageOrder,
                'submitted_by_user_id' => $submitter->id,
                'submitted_at' => now(),
                'due_at' => $dueAt,
                'submission_notes' => $options['notes'] ?? null,
            ]);

            $this->createSnapshot($submission, $payload, 1, $submitter);
            $this->assignmentService->materializeAssignments($submission, $workflow);

            $this->auditService->log(
                $submission,
                'submitted',
                "Submitted '{$submission->title}' for approval using workflow '{$workflow->name}'.",
                $submitter
            );

            return $submission->fresh(['snapshots', 'assignments', 'workflow.stages']);
        });
    }

    /**
     * @param  array<string, mixed>  $options
     */
    public function resubmit(ApprovalSubmission $submission, User $actor, array $options = []): ApprovalSubmission
    {
        if (! $submission->status->canTransitionTo(ApprovalStatus::Resubmitted)) {
            throw new InvalidArgumentException("Cannot resubmit from status '{$submission->status->label()}'.");
        }

        $brand = $submission->brand;
        $entry = $submission->calendarEntry;
        $project = $submission->studioProject;

        $payload = $this->assembleSnapshotPayload($brand, $entry, $project);
        $this->validateRequirements($brand, $payload['content_format'], $payload);

        return DB::transaction(function () use ($submission, $actor, $payload, $options): ApprovalSubmission {
            $nextVersion = ((int) $submission->snapshots()->max('version_number')) + 1;
            $this->createSnapshot($submission, $payload, $nextVersion, $actor);

            $workflow = $submission->workflow;
            $this->assignmentService->reactivateForResubmission(
                $submission,
                $workflow?->revision_behavior ?? 'restart_current_stage'
            );

            $submission->update([
                'status' => ApprovalStatus::Resubmitted->value,
                'title' => $payload['title'],
                'submitted_at' => now(),
                'submission_notes' => $options['notes'] ?? $submission->submission_notes,
            ]);

            $this->auditService->log(
                $submission,
                'resubmitted',
                "Resubmitted version v{$nextVersion} for review.",
                $actor,
                null,
                ['version_number' => $nextVersion]
            );

            return $submission->fresh(['snapshots', 'assignments']);
        });
    }

    public function withdraw(ApprovalSubmission $submission, User $actor, ?string $reason = null): ApprovalSubmission
    {
        if (! $submission->status->canTransitionTo(ApprovalStatus::Withdrawn)) {
            throw new InvalidArgumentException("Cannot withdraw submission in '{$submission->status->label()}' status.");
        }

        return DB::transaction(function () use ($submission, $actor, $reason): ApprovalSubmission {
            $submission->update([
                'status' => ApprovalStatus::Withdrawn->value,
                'completed_at' => now(),
            ]);

            $submission->assignments()->whereIn('status', ['pending', 'active'])->update(['status' => 'skipped']);

            $this->auditService->log(
                $submission,
                'withdrawn',
                'Submission withdrawn' . ($reason ? ": {$reason}" : '.'),
                $actor
            );

            return $submission->refresh();
        });
    }

    public function invalidateApprovedSubmissionsForProject(ContentStudioProject $project, User $actor): void
    {
        $settings = $this->workflowService->getOrCreateSettings($project->brand);
        if (! $settings->invalidate_approval_on_edit) {
            return;
        }

        $approved = ApprovalSubmission::where('content_studio_project_id', $project->id)
            ->where('status', ApprovalStatus::Approved->value)
            ->get();

        foreach ($approved as $submission) {
            $submission->update(['status' => ApprovalStatus::Expired->value]);
            $this->auditService->log(
                $submission,
                'approval_invalidated',
                'Approval invalidated because underlying creative content was modified after approval.',
                $actor
            );
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function assembleSnapshotPayload(Brand $brand, ?ContentCalendarEntry $entry, ?ContentStudioProject $project): array
    {
        $variation = $project?->variations()->where('is_selected', true)->first()
            ?? $project?->variations()->first();

        $brief = $project?->brief;
        $assets = $project?->assets()->get()->map(fn ($a) => [
            'id' => $a->id,
            'title' => $a->title,
            'asset_type' => $a->asset_type,
            'mime_type' => $a->mime_type,
            'drive_file_id' => $a->drive_file_id,
            'drive_web_view_link' => $a->drive_web_view_link,
        ])->values()->all() ?? [];

        $carouselSlides = $project?->carousel?->slides()->get()->map(fn ($s) => [
            'id' => $s->id,
            'slide_number' => $s->slide_number,
            'slide_role' => $s->slide_role,
            'headline' => $s->headline,
            'body_copy' => $s->body_copy,
            'visual_prompt' => $s->visual_prompt,
            'asset_id' => $s->asset_id,
        ])->values()->all() ?? [];

        $storyboardScenes = $project?->storyboard?->scenes()->get()->map(fn ($sc) => [
            'id' => $sc->id,
            'scene_number' => $sc->scene_number,
            'duration_seconds' => $sc->duration_seconds,
            'visual_description' => $sc->visual_description,
            'voiceover' => $sc->voiceover,
            'on_screen_text' => $sc->on_screen_text,
        ])->values()->all() ?? [];

        $caption = $variation?->primary_text ?? $entry?->content_idea ?? '';

        return [
            'title' => $project?->title ?? $entry?->title ?? 'Untitled Submission',
            'platform' => $project?->platform?->value ?? $entry?->platform?->value ?? 'instagram',
            'content_format' => $project?->content_format?->value ?? $entry?->content_format?->value ?? 'single_image',
            'planned_publish_date' => $entry?->planned_publish_date?->toDateString(),
            'headline' => $variation?->headline ?? $entry?->title,
            'hook' => $variation?->hook,
            'caption' => $caption,
            'cta' => $variation?->cta ?? $brief?->cta ?? $entry?->cta_direction,
            'hashtags' => $variation?->hashtags ?? [],
            'brief_snapshot' => $brief ? [
                'revision_number' => $brief->revision_number,
                'key_message' => $brief->key_message,
                'creative_direction' => $brief->creative_direction,
                'visual_mood' => $brief->visual_mood,
                'text_overlay' => $brief->text_overlay,
                'cta' => $brief->cta,
            ] : ($entry?->creative_brief ? ['creative_brief' => $entry->creative_brief] : null),
            'assets_snapshot' => $assets,
            'carousel_snapshot' => $carouselSlides ?: null,
            'storyboard_snapshot' => $project?->storyboard ? [
                'hook_line' => $project->storyboard->hook_line,
                'full_script' => $project->storyboard->full_script,
                'scenes' => $storyboardScenes,
            ] : null,
            'metadata' => [
                'project_version' => $project?->current_version,
                'entry_revision' => $entry?->revision_number,
                'objective' => $project?->objective?->value ?? $entry?->primary_objective?->value,
                'campaign_name' => $entry?->campaign_name,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function validateRequirements(Brand $brand, string $format, array $payload): void
    {
        $settings = $this->workflowService->getOrCreateSettings($brand);
        $rules = $settings->required_fields_by_format ?? [];
        $required = $rules[$format] ?? $rules['default'] ?? ['caption'];

        foreach ($required as $field) {
            $missing = match ($field) {
                'caption' => trim((string) ($payload['caption'] ?? '')) === '',
                'hashtags' => empty($payload['hashtags']),
                'cta' => trim((string) ($payload['cta'] ?? '')) === '',
                'creative_brief' => empty($payload['brief_snapshot']),
                'primary_asset' => empty($payload['assets_snapshot']),
                'carousel_slides' => empty($payload['carousel_snapshot']),
                'storyboard' => empty($payload['storyboard_snapshot']['scenes'] ?? []),
                default => false,
            };

            if ($missing) {
                throw new InvalidArgumentException("Missing required submission field for {$format}: {$field}.");
            }
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function createSnapshot(ApprovalSubmission $submission, array $payload, int $versionNumber, User $actor): ApprovalSubmissionSnapshot
    {
        return ApprovalSubmissionSnapshot::create([
            'approval_submission_id' => $submission->id,
            'organization_id' => $submission->organization_id,
            'brand_id' => $submission->brand_id,
            'version_number' => $versionNumber,
            'title' => $payload['title'],
            'platform' => $payload['platform'],
            'content_format' => $payload['content_format'],
            'planned_publish_date' => $payload['planned_publish_date'],
            'headline' => $payload['headline'],
            'hook' => $payload['hook'],
            'caption' => $payload['caption'],
            'cta' => $payload['cta'],
            'hashtags' => $payload['hashtags'],
            'brief_snapshot' => $payload['brief_snapshot'],
            'assets_snapshot' => $payload['assets_snapshot'],
            'carousel_snapshot' => $payload['carousel_snapshot'],
            'storyboard_snapshot' => $payload['storyboard_snapshot'],
            'metadata' => $payload['metadata'],
            'created_by_user_id' => $actor->id,
            'created_at' => now(),
        ]);
    }
}
