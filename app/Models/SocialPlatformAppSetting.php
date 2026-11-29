<?php

namespace App\Models;

use App\Enums\SocialPlatform;
use Illuminate\Database\Eloquent\Model;

class SocialPlatformAppSetting extends Model
{
    protected $fillable = [
        'platform',
        'display_name',
        'client_id',
        'client_secret',
        'webhook_secret',
        'api_version',
        'redirect_uri',
        'default_scopes',
        'max_retries',
        'max_media_size_mb',
        'is_enabled',
        'extra_config',
    ];

    protected $hidden = [
        'client_id',
        'client_secret',
        'webhook_secret',
    ];

    protected function casts(): array
    {
        return [
            'platform' => SocialPlatform::class,
            'client_id' => 'encrypted',
            'client_secret' => 'encrypted',
            'webhook_secret' => 'encrypted',
            'default_scopes' => 'array',
            'max_retries' => 'integer',
            'max_media_size_mb' => 'integer',
            'is_enabled' => 'boolean',
            'extra_config' => 'array',
        ];
    }
}
