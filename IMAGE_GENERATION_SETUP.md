# Image Generation Setup Guide

## 1. Overview
Phase 5 integrates capability-aware image generation through `ImageGenerationProviderInterface`, with `GeminiImageGenerationProvider` bound as the default implementation (`config/ai.php` -> `image_generation`).

## 2. Super Admin Configuration
1. Sign in as a **Super Admin** user (`is_super_admin = true`).
2. Open **Administration -> Image Provider** (`/studio/image-settings`).
3. Configure:
   - **Provider Name**: e.g., `Gemini Imagen` (`provider_key = gemini_imagen`).
   - **Default Model**: `imagen-3.0-generate-002` (or `gemini-2.5-flash-image`).
   - **API Key**: Optional override (encrypted at rest using Laravel's `encrypted` cast). If left blank, the manager falls back to the active Gemini AI provider key or `GEMINI_API_KEY`.
   - **Max Images Per Request**: `1`–`4`.
   - **Max File Size (MB)**: `1`–`25` (default `10`).
   - **Enable AI image generation in Content Studio**: Toggle `is_active`.

## 3. Capability Validation & Failure Handling
Before dispatching generation requests, `ImageGenerationManager::resolveConfiguration()` checks:
- Whether `is_active` is enabled.
- Whether an API key is available.
- Whether the selected model and aspect ratio are supported by the provider's `capabilities()`.

If disabled or unconfigured, Content Studio disables the generation button and displays a clear notice rather than failing silently.

## 4. Temporary Storage & Google Drive Archival
- Generated images are written temporarily to `storage/app/private/temp-studio/...` (local disk).
- `ArchiveStudioAssetToDriveJob` uploads the asset to the organization's connected Google Drive under the brand's `Content Studio` subfolder hierarchy, records `drive_file_id` and `drive_web_view_link`, and deletes the temporary local file.
- `CleanupTemporaryStudioFilesJob` removes any orphaned temporary files.
