<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GoogleDriveFolder extends Model
{
    use HasFactory;

    public const TYPE_ROOT = 'root';
    public const TYPE_BRAND_ROOT = 'brand_root';
    public const TYPE_RAW_ASSETS = 'raw_assets';
    public const TYPE_GENERATED_CONTENT = 'generated_content';
    public const TYPE_APPROVED_ASSETS = 'approved_assets';
    public const TYPE_PUBLISHED_ARCHIVE = 'published_archive';
    public const TYPE_BRAND_KIT = 'brand_kit';

    /**
     * Standard subfolders automatically created inside each brand folder.
     *
     * @return array<string, string>
     */
    public static function standardBrandSubfolders(): array
    {
        return [
            self::TYPE_BRAND_KIT => '01 - Brand Kit & Logos',
            self::TYPE_RAW_ASSETS => '02 - Raw Media Assets',
            self::TYPE_GENERATED_CONTENT => '03 - AI Generated Content',
            self::TYPE_APPROVED_ASSETS => '04 - Approved for Publishing',
            self::TYPE_PUBLISHED_ARCHIVE => '05 - Published Archive',
        ];
    }

    protected $fillable = [
        'organization_id',
        'brand_id',
        'google_drive_connection_id',
        'drive_folder_id',
        'parent_drive_folder_id',
        'name',
        'folder_type',
        'web_view_link',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function connection(): BelongsTo
    {
        return $this->belongsTo(GoogleDriveConnection::class, 'google_drive_connection_id');
    }
}
