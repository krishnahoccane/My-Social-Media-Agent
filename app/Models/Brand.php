<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Brand extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'organization_id',
        'name',
        'slug',
        'logo_path',
        'website',
        'industry',
        'description',
        'timezone',
        'business_overview',
        'target_audience',
        'brand_personality',
        'communication_tone',
        'marketing_objectives',
        'preferred_languages',
        'content_preferences',
        'restricted_topics',
        'custom_ai_instructions',
        'settings',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'preferred_languages' => 'array',
            'content_preferences' => 'array',
            'restricted_topics' => 'array',
            'settings' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function scopeForOrganization(Builder $query, int|Organization $organization): Builder
    {
        $organizationId = $organization instanceof Organization ? $organization->id : $organization;

        return $query->where('organization_id', $organizationId);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(BrandProduct::class);
    }

    public function guidelines(): HasMany
    {
        return $this->hasMany(BrandGuideline::class);
    }

    public function socialAccounts(): HasMany
    {
        return $this->hasMany(SocialAccount::class);
    }

    public function googleDriveFolders(): HasMany
    {
        return $this->hasMany(GoogleDriveFolder::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }
}
