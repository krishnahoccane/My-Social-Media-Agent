<?php

namespace App\Policies;

use App\Models\ApprovalWorkflow;
use App\Models\User;

class ApprovalWorkflowPolicy
{
    public function view(User $user, ApprovalWorkflow $workflow): bool
    {
        return $user->belongsToOrganization($workflow->organization);
    }

    public function manage(User $user, ApprovalWorkflow $workflow): bool
    {
        if (! $user->belongsToOrganization($workflow->organization)) {
            return false;
        }

        $role = $user->roleInOrganization($workflow->organization);

        return $role ? $role->canManageOrganization() : false;
    }
}
