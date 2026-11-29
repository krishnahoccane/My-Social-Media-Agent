# Phase 6 — Approval & Collaboration Architecture

## 1. Overview
Phase 6 implements a multi-stage approval, collaboration, immutable snapshot, and external client review engine inside the existing Laravel 13 modular monolith (`App\Services\Approval\*`, `App\Livewire\Approvals\*`).

## 2. Lifecycle & State Separation
- **Creative Production Status** (`ContentStudioProject::$status`), **Approval Status** (`ApprovalStatus`), and **Publishing Status** (deferred to Phase 7+) are strictly separated.
- **ApprovalStatus Enum**: `draft`, `submitted`, `in_review`, `revision_requested`, `resubmitted`, `approved`, `rejected`, `withdrawn`, `expired` with transition validation via `ApprovalStatus::canTransitionTo()`.
- Approving content **never** triggers automatic publishing.

## 3. Database Tables (6 Migrations)
- `approval_workflows`, `approval_workflow_stages`, `approval_settings`
- `approval_submissions`, `approval_submission_snapshots` (immutable)
- `approval_assignments`, `approval_decisions` (immutable)
- `approval_comments`, `approval_comment_mentions`, `approval_annotations`, `approval_activity_logs` (immutable)
- `client_review_invitations`
- `approval_notification_logs`

## 4. Core Services
- `ApprovalWorkflowService`: Workflow & stage CRUD, default brand/org workflow resolution, format-specific submission requirements (`ApprovalSetting`).
- `ApprovalSubmissionService`: Submission from Phase 4 Calendar or Phase 5 Content Studio, duplicate active submission prevention, immutable snapshot creation, resubmission, withdrawal, and post-approval edit invalidation.
- `ApprovalAssignmentService` & `ApprovalDecisionService`: Row-locked transactional decision recording, sequential/parallel stage progression, `all` vs `any_one` rules, and self-approval enforcement.
- `ApprovalCollaborationService`: Internal vs `client_visible` threaded comments, `@mention` tracking, resolution toggles, author-only editing, and normalized-coordinate image annotations.
- `ClientReviewPortalService`: SHA-256 hashed random tokens, optional passcodes, expiration, revocation, and scoped submission access.
- `ApprovalDeadlineService` & `ApprovalNotificationService`: Three-batch window integration (`BatchScheduleService` / `content_batches`), deduplicated brand-timezone reminders, and overdue flagging without auto-approval.
- `ApprovalAiReviewService`: Advisory-only Gemini review (`advisory_only = true`).
