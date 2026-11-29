<?php

namespace App\Services\Publishing;

use App\Models\ContentStudioAsset;
use App\Models\SocialPublishingDestination;
use App\Models\SocialPublishingMedia;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use InvalidArgumentException;

class SocialMediaPreparationService
{
    /**
     * Prepare media references and short-lived signed delivery URLs from the approved snapshot.
     *
     * @return list<array<string, mixed>>
     */
    public function prepareForDestination(SocialPublishingDestination $destination): array
    {
        $refs = $destination->media_references ?? [];
        if (empty($refs)) {
            return [];
        }

        $prepared = [];
        foreach ($refs as $ref) {
            $assetId = $ref['id'] ?? null;
            $asset = $assetId ? ContentStudioAsset::where('brand_id', $destination->brand_id)->find($assetId) : null;

            $mime = $ref['mime_type'] ?? $asset?->mime_type ?? 'image/png';
            if (! str_starts_with($mime, 'image/') && ! str_starts_with($mime, 'video/')) {
                throw new InvalidArgumentException("Unsupported media MIME type '{$mime}' for publishing.");
            }

            $mediaRecord = SocialPublishingMedia::firstOrCreate(
                [
                    'social_publishing_destination_id' => $destination->id,
                    'content_studio_asset_id' => $asset?->id,
                ],
                [
                    'organization_id' => $destination->organization_id,
                    'brand_id' => $destination->brand_id,
                    'drive_file_id' => $ref['drive_file_id'] ?? $asset?->drive_file_id,
                    'temp_local_path' => $asset?->temp_local_path,
                    'mime_type' => $mime,
                    'file_size_bytes' => $asset?->file_size_bytes,
                    'status' => 'prepared',
                ]
            );

            $signedUrl = URL::temporarySignedRoute(
                'publishing.media.serve',
                now()->addMinutes(30),
                ['media' => $mediaRecord->id]
            );

            $prepared[] = [
                'media_id' => $mediaRecord->id,
                'asset_id' => $asset?->id,
                'drive_file_id' => $mediaRecord->drive_file_id,
                'mime_type' => $mime,
                'signed_url' => $signedUrl,
            ];
        }

        return $prepared;
    }

    public function cleanupDestinationMedia(SocialPublishingDestination $destination): void
    {
        $items = $destination->media()->get();
        foreach ($items as $item) {
            if ($item->temp_local_path && $item->drive_file_id && Storage::disk('local')->exists($item->temp_local_path)) {
                Storage::disk('local')->delete($item->temp_local_path);
            }
            $item->update(['status' => 'cleaned']);
        }
    }
}
