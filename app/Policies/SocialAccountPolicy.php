<?php

namespace App\Policies;

use App\Models\Brand;
use App\Models\SocialAccount;
use App\Models\User;

class SocialAccountPolicy
{
    public function viewAny(User $user, Brand $brand): bool
    {
        return $user->belongsToOrganization($brand->organization_id);
    }

    public function view(User $user, SocialAccount $socialAccount): bool
    {
        return $user->belongsToOrganization($socialAccount->organization_id);
    }

    public function create(User $user, Brand $brand): bool
    {
        $role = $user->roleInOrganization($brand->organization_id);

        return $role?->canManageSocialAccounts() ?? false;
    }

    public function update(User $user, SocialAccount $socialAccount): bool
    {
        $role = $user->roleInOrganization($socialAccount->organization_id);

        return $role?->canManageSocialAccounts() ?? false;
    }

    public function delete(User $user, SocialAccount $socialAccount): bool
    {
        $role = $user->roleInOrganization($socialAccount->organization_id);

        return $role?->canManageSocialAccounts() ?? false;
    }
}
