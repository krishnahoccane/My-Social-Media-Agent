<?php

namespace App\Services\Context;

use App\Models\Brand;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

class TenantContext
{
    public function currentOrganization(?User $user): ?Organization
    {
        if (! $user) {
            return null;
        }

        if ($user->current_organization_id) {
            $organization = $user->organizations()
                ->where('organizations.id', $user->current_organization_id)
                ->wherePivot('is_active', true)
                ->first();

            if ($organization) {
                return $organization;
            }
        }

        $fallback = $user->organizations()
            ->wherePivot('is_active', true)
            ->orderBy('organizations.id')
            ->first();

        if ($fallback) {
            $user->forceFill(['current_organization_id' => $fallback->id])->saveQuietly();
        }

        return $fallback;
    }

    public function switchOrganization(User $user, Organization $organization): Organization
    {
        if (! $user->belongsToOrganization($organization)) {
            throw new AuthorizationException('You do not have access to this organization.');
        }

        $firstBrand = $organization->brands()->active()->orderBy('id')->first()
            ?? $organization->brands()->orderBy('id')->first();

        $user->forceFill([
            'current_organization_id' => $organization->id,
            'current_brand_id' => $firstBrand?->id,
        ])->saveQuietly();

        return $organization;
    }

    public function currentBrand(?User $user): ?Brand
    {
        $organization = $this->currentOrganization($user);

        if (! $user || ! $organization) {
            return null;
        }

        if ($user->current_brand_id) {
            $brand = Brand::query()
                ->forOrganization($organization)
                ->where('id', $user->current_brand_id)
                ->first();

            if ($brand) {
                return $brand;
            }
        }

        $fallback = Brand::query()
            ->forOrganization($organization)
            ->active()
            ->orderBy('id')
            ->first()
            ?? Brand::query()->forOrganization($organization)->orderBy('id')->first();

        $user->forceFill(['current_brand_id' => $fallback?->id])->saveQuietly();

        return $fallback;
    }

    public function switchBrand(User $user, Brand $brand): Brand
    {
        $organization = $this->currentOrganization($user);

        if (! $organization || $brand->organization_id !== $organization->id) {
            throw new AuthorizationException('This brand does not belong to your active organization.');
        }

        $user->forceFill(['current_brand_id' => $brand->id])->saveQuietly();

        return $brand;
    }
}
