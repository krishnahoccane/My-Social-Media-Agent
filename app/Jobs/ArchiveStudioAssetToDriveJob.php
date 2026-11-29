<?php

namespace App\Jobs;

use App\Models\ContentStudioAsset;
use App\Services\GoogleDrive\GoogleDriveService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ArchiveStudioAssetToDriveJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [30, 120, 300];

    public function __construct(
        public readonly int $assetId
    ) {}

    public function handle(GoogleDriveService $driveService): void
    {
        $asset = ContentStudioAsset::with('brand.organization')->find($this->assetId);
        if (! $asset || ! $asset->temp_local_path) {
            return;
        }

        if (! Storage::disk('local')->exists($asset->temp_local_path)) {
            return;
        }

        $organization = $asset->brand->organization;
        $connection = $organization->googleDriveConnection;
        if (! $connection || ! $connection->isConnected()) {
            $asset->update(['drive_sync_status' => 'not_connected']);

            return;
        }

        $subfolderKey = match ($asset->asset_type) {
            'carousel_slide' => 'studio_carousel_assets',
            'thumbnail' => 'studio_thumbnails',
            'video_clip' => 'studio_reels_videos',
            default => 'studio_generated_images',
        };

        try {
            $bytes = Storage::disk('local')->get($asset->temp_local_path);
            $ext = pathinfo($asset->temp_local_path, PATHINFO_EXTENSION) ?: 'png';
            $filename = str_replace(' ', '-', strtolower($asset->title)) . "-{$asset->id}.{$ext}";

            $driveFile = $driveService->uploadStudioAsset(
                $organization,
                $asset->brand,
                $subfolderKey,
                $filename,
                $bytes,
                $asset->mime_type
            );

            $asset->update([
                'drive_file_id' => $driveFile['id'],
                'drive_web_view_link' => $driveFile['web_view_link'] ?? null,
                'drive_sync_status' => 'synced',
            ]);

            // Delete temporary local file after successful Google Drive archival
            Storage::disk('local')->delete($asset->temp_local_path);
            $asset->update(['temp_local_path' => null]);
        } catch (Throwable $e) {
            $asset->update(['drive_sync_status' => 'failed']);
            throw $e;
        }
    }
}
