<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SocialPublishingMedia extends Model
{
    protected $fillable = [
        'social_publishing_destination_id',
        'content_studio_asset_id',
        'organization_id',
        'brand_id',
        'drive_file_id',
        'temp_local_path',
        'mime_type',
        'file_size_bytes',
        'remote_media_id',
        'status',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'file_size_bytes' => 'integer',
        ];
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(SocialPublishingDestination::class, 'social_publishing_destination_id');
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(ContentStudioAsset::class, 'content_studio_asset_id');
    }
}
