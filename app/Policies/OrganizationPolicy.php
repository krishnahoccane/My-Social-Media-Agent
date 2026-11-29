<?php

namespace App\Policies;

use App\Enums\OrganizationRole;
use App\Models\Organization;
use App\Models\User;

class OrganizationPolicy
{
    public function view(User $user, Organization $organization): bool
    {
        return $user->isSuperAdmin() || $user->belongsToOrganization($organization);
    }

    public function update(User $user, Organization $organization): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        $role = $user->roleInOrganization($organization);

        return $role?->canManageOrganization() ?? false;
    }

    public function manageMembers(User $user, Organization $organization): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        $role = $user->roleInOrganization($organization);

        return $role?->canManageOrganization() ?? false;
    }

    public function delete(User $user, Organization $organization): bool
    {
        return $user->roleInOrganization($organization) === OrganizationRole::Owner;
    }
}
