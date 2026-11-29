# Content Planning & Calendar Architecture (Phase 4)

## Content Strategy & Pillars

- `App\Services\Content\ContentStrategyService`: Manages per-brand `BrandContentStrategy` and `ContentPillar` records, validating that active pillar allocations total 100% when `use_percentage_allocation` is enabled.

## Three-Batch Monthly Content Workflow

`App\Services\Content\BatchScheduleService` dynamically computes stage boundaries using Carbon in each brand's configured timezone:

| Batch | Preparation | Initial Approval | Finalization | Publishing |
|---|---|---|---|---|
| **Batch 1** | 1st–5th (current month) | 6th–10th | 11th–15th | 16th–25th |
| **Batch 2** | 11th–15th (current month) | 16th–20th | 21st–25th | 26th–5th (next month) |
| **Batch 3** | 21st–25th (prev month) | 26th–last day of prev month | 1st–5th (pub month) | 6th–15th (pub month) |

- Handles Feb 28 / Feb 29 leap years, 30/31-day months, and Dec–Jan boundaries.
- Idempotent generation keyed by `(brand_id, publishing_period_key)`.
- Never auto-approves content when a deadline expires.

## Calendar, Revisions & AI Planning

- `App\Services\Content\ContentCalendarService`: Creates, edits, reschedules, duplicates, and restores entries while validating `ContentFormat::supportedForPlatform()` and recording immutable `ContentCalendarEntryRevision` snapshots.
- `App\Services\AI\Agents\ContentPlanningAgent`: Generates structured JSON content plan proposals using brand context, pillars, and Phase 3 research; validates every entry before user review/acceptance.
- `App\Jobs\RunContentBatchAutomationJob` & `content:run-batch-automation` (daily) generate upcoming batches and send preparation reminders.
- `GoogleDriveService::provisionBrandContentCalendarFolders()` creates `Content Calendar/{Content Plans,Batch Reports,Planning Exports,Creative Briefs}` for Drive exports.
