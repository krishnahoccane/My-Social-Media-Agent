<?php

namespace App\Policies;

use App\Models\Brand;
use App\Models\Organization;
use App\Models\User;

class BrandPolicy
{
    public function viewAny(User $user, Organization $organization): bool
    {
        return $user->belongsToOrganization($organization);
    }

    public function view(User $user, Brand $brand): bool
    {
        return $user->belongsToOrganization($brand->organization_id);
    }

    public function create(User $user, Organization $organization): bool
    {
        $role = $user->roleInOrganization($organization);

        return $role?->canManageBrands() ?? false;
    }

    public function update(User $user, Brand $brand): bool
    {
        $role = $user->roleInOrganization($brand->organization_id);

        return $role?->canManageBrands() ?? false;
    }

    public function delete(User $user, Brand $brand): bool
    {
        $role = $user->roleInOrganization($brand->organization_id);

        return $role?->canDeleteBrands() ?? false;
    }
}
