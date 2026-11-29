# Media Delivery Architecture

- **Primary Permanent Archive**: Google Drive API v3 (`ContentStudioAsset::$drive_file_id`). Media binaries are never stored in MySQL.
- **Signed Temporary Delivery**: `SocialMediaPreparationService` creates `SocialPublishingMedia` records and issues 30-minute signed URLs (`URL::temporarySignedRoute('publishing.media.serve', ...)`).
- **Access Control & Cleanup**: `PublishingController::serveSignedMedia()` verifies `hasValidSignature()` before streaming temporary local files. `cleanupDestinationMedia()` deletes temporary local files once Drive-archived media is published.
