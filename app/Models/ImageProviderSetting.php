<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImageProviderSetting extends Model
{
    protected $fillable = [
        'organization_id',
        'provider_key',
        'name',
        'api_key',
        'cloudflare_account_id',
        'cloudflare_api_token',
        'default_model',
        'supported_models',
        'supported_aspect_ratios',
        'max_images_per_request',
        'max_file_size_mb',
        'is_active',
    ];

    protected $hidden = ['api_key', 'cloudflare_api_token'];

    protected function casts(): array
    {
        return [
            'api_key' => 'encrypted',
            'cloudflare_api_token' => 'encrypted',
            'supported_models' => 'array',
            'supported_aspect_ratios' => 'array',
            'max_images_per_request' => 'integer',
            'max_file_size_mb' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
