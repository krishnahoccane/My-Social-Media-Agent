<?php

namespace App\Policies;

use App\Models\ContentStudioProject;
use App\Models\User;

class ContentStudioProjectPolicy
{
    public function view(User $user, ContentStudioProject $project): bool
    {
        return $user->belongsToOrganization($project->organization_id);
    }

    public function update(User $user, ContentStudioProject $project): bool
    {
        return $user->belongsToOrganization($project->organization_id)
            && ($user->roleInOrganization($project->organization_id)?->canManageBrands() ?? false);
    }

    public function delete(User $user, ContentStudioProject $project): bool
    {
        return $this->update($user, $project);
    }
}
