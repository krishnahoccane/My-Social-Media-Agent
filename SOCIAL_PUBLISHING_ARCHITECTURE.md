# Phase 7 — Social Media Publishing Architecture

## 1. Overview
Phase 7 implements a multi-platform, approval-enforced **Social Media Publishing & Scheduling Engine** (`App\Services\Publishing\*`, `App\Livewire\Publishing\*`) inside the existing Laravel 13 modular monolith.

## 2. Core Separation of Concerns
1. **Approved Content** (`ApprovalSubmission` + immutable `ApprovalSubmissionSnapshot`)
2. **Publishing Job** (`SocialPublishingJob`): Organization/brand-scoped schedule, timezone, idempotency key, overall `PublishingJobStatus`.
3. **Publishing Destination** (`SocialPublishingDestination`): Independent per-account/per-platform record, payload snapshot, `PublishingDestinationStatus`, `platform_post_id`, `platform_permalink`, `remote_container_id`.
4. **Publishing Attempt** (`SocialPublishingAttempt`): Immutable execution log (`attempt_number`, `correlation_id`, `duration_ms`, `http_status`, `error_category`, `retry_decision`, `sanitized_response`).
5. **Media Delivery** (`SocialPublishingMedia`): Short-lived signed URLs (`publishing.media.serve`) and cleanup after completion.

## 3. Approval Enforcement
- `SocialPublishingService::createPublishingJob()` strictly requires `ApprovalStatus::Approved` and builds payloads exclusively from `ApprovalSubmissionSnapshot`.
- `SocialPublishingExecutionService::executeDestination()` revalidates `ApprovalStatus::Approved` immediately before calling any platform API; if an approval was expired/revoked, the destination transitions to `Blocked`.
