# External Client Review Portal

## 1. Creating Secure Invitations
From the **Approval Review Workspace** (`/approvals/{submission}/review`), authorized team members can generate an external client review link:
- **Random 64-character token**: Only the SHA-256 hash (`token_hash`) is stored in `client_review_invitations`.
- **Expiration & Revocation**: Links expire automatically after 1–30 days and can be revoked or re-issued at any time.
- **Optional Passcode**: Protected via `Hash::make()` and verified per session.
- **Rate Limiting**: All `/client-review/*` routes are throttled (`throttle:30,1`).

## 2. Strict Data Isolation
The external portal (`resources/views/layouts/client-portal.blade.php` & `ClientReviewController`) renders the organization's white-label theme (`WhiteLabelThemeService::themeCss()`) with **zero internal administrative navigation**. External clients can only view:
- The explicitly shared submission snapshot(s).
- `client_visible` comments.

Internal-only comments, internal organization users, other brands, AI prompts, and provider credentials are never exposed.

## 3. Unified Decision Engine
Client approvals, revision requests, and rejections submitted at `/client-review/{token}/decision` are recorded in `approval_decisions` by `ApprovalDecisionService::recordClientDecision()` using the same transactional state machine as internal reviewers.
