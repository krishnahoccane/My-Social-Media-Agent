# Approval Security & Data Integrity

## 1. Tenant, Brand & Stage Authorization
- `ApprovalSubmissionPolicy` and `ApprovalWorkflowPolicy` enforce organization membership and brand access.
- `ApprovalDecisionService` verifies active stage assignment (`ApprovalAssignmentService::findActiveAssignmentForUser`) and blocks self-approval when `allow_self_approval` is `false`.
- Browser-supplied organization, brand, or workflow IDs are never trusted without server-side validation.

## 2. Immutability & Concurrency
- `ApprovalSubmissionSnapshot`, `ApprovalDecision`, and `ApprovalActivityLog` throw `LogicException` on `updating` or `deleting`.
- `ApprovalDecisionService` wraps decisions in `DB::transaction()` with `lockForUpdate()` on the submission row and enforces a unique constraint on `(approval_assignment_id, approval_submission_snapshot_id)`.
- `ApprovalStatus::canTransitionTo()` prevents arbitrary status manipulation.

## 3. Client Portal Protections
- Non-enumerable 64-char random tokens stored as SHA-256 hashes.
- Expired or revoked invitations return `404`.
- Internal comments (`visibility = 'internal'`) are strictly excluded from client portal queries.
- `/client-review/*` endpoints are protected by CSRF and `throttle:30,1` rate limiting.
