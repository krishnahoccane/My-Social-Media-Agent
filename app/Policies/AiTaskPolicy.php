<?php

namespace App\Policies;

use App\Models\AiTask;
use App\Models\User;

class AiTaskPolicy
{
    public function view(User $user, AiTask $task): bool
    {
        return $user->belongsToOrganization($task->organization_id);
    }

    public function update(User $user, AiTask $task): bool
    {
        return $user->belongsToOrganization($task->organization_id)
            && ($user->roleInOrganization($task->organization_id)?->canManageBrands() ?? false);
    }
}
