<?php

namespace App\Policies;

use App\Models\Organization;
use App\Models\User;

class GoogleDriveConnectionPolicy
{
    public function view(User $user, Organization $organization): bool
    {
        return $user->belongsToOrganization($organization);
    }

    public function manage(User $user, Organization $organization): bool
    {
        return $user->isOwnerOf($organization);
    }
}
