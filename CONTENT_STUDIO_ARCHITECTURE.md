# Phase 5 — AI Content Studio Architecture

## 1. Overview
The **AI Content Studio** (`App\Services\Studio\*`, `App\Livewire\Studio\*`) is a modular Laravel 13 workspace inside the multi-organization, multi-brand monolith. It transforms planned calendar entries (Phase 4) or standalone creative projects into production-ready copy variations, creative briefs, AI-generated visuals, multi-slide carousels, and short-video/Reel storyboards—while keeping Google Drive as the permanent asset archive.

## 2. Database Schema
- `content_studio_projects`: Top-level creative workspace scoped by `organization_id`, `brand_id`, and optional `content_calendar_entry_id`. Tracks `platform`, `content_format`, `objective`, `status` (`StudioProjectStatus`), and `selected_variation_id`.
- `content_studio_variations`: Versioned AI/manual copy variations (`version_number`, `variation_type`, `headline`, `hook`, `primary_text`, `supporting_text`, `cta`, `hashtags`, `keywords`, `pinned_comment`, `thumbnail_title`, `is_selected`).
- `content_studio_briefs` & `content_studio_brief_revisions`: Structured creative briefs (`key_message`, `creative_direction`, `visual_mood`, `text_overlay`, `cta`, `ai_generation_instructions`) with immutable revision snapshots.
- `content_studio_assets`: Metadata for generated images and uploaded reference assets (`temp_local_path`, `drive_file_id`, `drive_web_view_link`, `drive_sync_status`, `status`). Media binaries are **never** stored in MySQL.
- `content_studio_carousels` & `content_studio_carousel_slides`: Ordered slide decks (`slide_number`, `slide_role`, `headline`, `body_copy`, `visual_prompt`, `asset_id`).
- `content_studio_storyboards` & `content_studio_storyboard_scenes`: Short-video/Reel script and scene timelines (`scene_number`, `duration_seconds`, `visual_description`, `camera_direction`, `voiceover`, `on_screen_text`, `transition`). **Note:** FFmpeg video rendering is not implemented in Phase 5; this module provides script and storyboard planning only.
- `image_provider_settings`: Super Admin configuration for image generation (`provider_key`, `name`, encrypted `api_key`, `default_model`, `max_images_per_request`, `max_file_size_mb`, `is_active`).

## 3. Service Layer
- `ContentStudioService`: Project creation, creating from a `ContentCalendarEntry` (preserving original calendar fields and status), and attaching Studio deliverables back to a calendar entry with a new calendar revision.
- `ContentCopywritingService`: Brand-context-aware multi-variation copywriting and transformations (`shorten`, `expand`, `conversational`, `professional`, `persuasive`, `improve_hook`, `improve_cta`, `adapt_platform`, `translate`) via `AIRequestHandler`.
- `CreativeBriefService`: AI brief generation and manual upsert with revision history.
- `ImageGenerationManager` & `GeminiImageGenerationProvider`: Capability-checked image generation (`ImageGenerationProviderInterface`), usage tracking via `AIUsageTracker`, temporary local storage, and queued Drive archival.
- `CarouselStudioService` & `StoryboardStudioService`: Slide/scene CRUD, reordering, and AI outline/script generation.
- `GoogleDriveService`: `provisionBrandStudioFolders()` and `uploadStudioAsset()` for permanent archival under `Content Studio/*`.

## 4. Queued Jobs
- `GenerateImageAssetJob`: Asynchronous image generation execution.
- `ArchiveStudioAssetToDriveJob`: Uploads temporary local files to Google Drive, saves `drive_file_id` and `drive_web_view_link`, marks `drive_sync_status = 'synced'`, and deletes `temp_local_path`.
- `CleanupTemporaryStudioFilesJob`: Sweeps stale temporary local files after archival.

## 5. AI Tool Integration
`AIToolRegistry` and `AIToolExecutor` expose six brand-isolated Studio tools:
- `get_content_project`
- `generate_caption_variations`
- `create_creative_brief`
- `generate_carousel_outline`
- `generate_reel_script`
- `get_brand_assets`
