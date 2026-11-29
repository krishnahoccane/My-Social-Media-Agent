# Approval Workflow & Collaboration Guide

## 1. Configuring Workflows
Navigate to **Approvals -> Approval Workflows** (`/approvals/workflows`) to create single-step, two-step, or multi-stage workflows:
- **Execution Mode**: `sequential` (advances only after stage completion) or `parallel`.
- **Approval Rule**: `all` (every assigned reviewer must approve) or `any_one` (first approval completes the stage).
- **Self-Approval**: Disabled by default (`allow_self_approval = false`).
- **External Client Stage**: Mark a stage as `is_client_stage` when client sign-off is required.

## 2. Submitting Content for Approval
Users can submit directly from:
- **Content Calendar Entry** (`/content/calendar/entries/{entry}` -> **Submit for Approval**)
- **Content Studio Workspace** (`/studio/projects/{project}` -> **Submit for Approval**)

Submission validates brand-configured required fields per format and freezes an **immutable snapshot** (`v1`, `v2`, ...). Subsequent edits to drafts never mutate an already-submitted snapshot.

## 3. Reviewing, Annotating & Requesting Revisions
- Open any submission in `/approvals/{submission}/review`.
- Reviewers can **Approve Stage**, **Request Revisions** (requires an explanation), or **Reject Submission**.
- Add **Internal Only** or **Client Visible** comments targeted at `general`, `caption`, `headline`, `cta`, `hashtags`, `image`, `carousel_slide`, or `storyboard_scene`, or pin normalized `(X%, Y%)` visual annotations.
- When revisions are requested, creators update the creative in Content Studio or Calendar and click **Resubmit New Snapshot**, preserving all prior snapshots, comments, and decisions.
