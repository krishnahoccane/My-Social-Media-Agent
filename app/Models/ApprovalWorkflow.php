<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ApprovalWorkflow extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'organization_id',
        'brand_id',
        'name',
        'description',
        'is_active',
        'is_default',
        'allow_self_approval',
        'requires_client_approval',
        'revision_behavior',
        'created_by_user_id',
        'updated_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_default' => 'boolean',
            'allow_self_approval' => 'boolean',
            'requires_client_approval' => 'boolean',
        ];
    }

    public function scopeForOrganization(Builder $query, int|Organization $organization): Builder
    {
        $id = $organization instanceof Organization ? $organization->id : $organization;

        return $query->where('organization_id', $id);
    }

    public function scopeForBrandOrOrgDefault(Builder $query, Brand $brand): Builder
    {
        return $query->where('organization_id', $brand->organization_id)
            ->where(fn (Builder $q) => $q->where('brand_id', $brand->id)->orWhereNull('brand_id'));
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function stages(): HasMany
    {
        return $this->hasMany(ApprovalWorkflowStage::class)->orderBy('stage_order');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(ApprovalSubmission::class);
    }
}
