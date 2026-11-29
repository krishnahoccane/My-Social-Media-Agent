# Content Studio Security & Tenant Isolation

## 1. Multi-Tenant & Multi-Brand Isolation
- Every Phase 5 table (`content_studio_projects`, `content_studio_variations`, `content_studio_briefs`, `content_studio_brief_revisions`, `content_studio_assets`, `content_studio_carousels`, `content_studio_carousel_slides`, `content_studio_storyboards`, `content_studio_storyboard_scenes`) carries both `organization_id` and `brand_id`.
- `ContentStudioProjectPolicy` enforces organization membership and brand access for `view`, `create`, `update`, and `delete`.
- `ContentStudioService::attachToCalendarEntry()` verifies that the target `ContentCalendarEntry` belongs to the same `brand_id` and `organization_id` as the project.
- `AIToolExecutor` scopes all 6 Studio AI tools strictly to the active `$organization` and `$brand`.

## 2. Super Admin Authorization
- `/studio/image-settings` (`GET` and `POST`) checks `auth()->user()->isSuperAdmin()` and returns `403 Forbidden` for all non-super-admin users.
- `ImageProviderSetting::api_key` is hidden from serialization (`$hidden = ['api_key']`) and encrypted at rest (`'api_key' => 'encrypted'`).

## 3. File & Binary Hygiene
- Media binaries are **never** stored in MySQL/MariaDB/SQLite.
- Reference uploads (`studio.assets.upload`) validate MIME types (`jpg,jpeg,png,webp`) and maximum file size (`config('ai.image_generation.max_file_size_mb')`).
- Local disk storage is strictly temporary until `ArchiveStudioAssetToDriveJob` archives the file to Google Drive and deletes `temp_local_path`.

## 4. Phase Boundary Guardrails
- Opening a calendar entry in Content Studio or attaching a Studio project back to a calendar entry **never** auto-approves the entry (`planning_status` remains unchanged) and **never** publishes to social platforms.
