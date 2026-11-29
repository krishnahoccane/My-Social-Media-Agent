<?php

namespace App\Policies;

use App\Models\ApprovalSubmission;
use App\Models\User;

class ApprovalSubmissionPolicy
{
    public function view(User $user, ApprovalSubmission $submission): bool
    {
        return $user->belongsToOrganization($submission->organization_id);
    }

    public function update(User $user, ApprovalSubmission $submission): bool
    {
        if (! $this->view($user, $submission)) {
            return false;
        }

        $role = $user->roleInOrganization($submission->organization);

        return $role ? $role->canManageBrands() : false;
    }

    public function decide(User $user, ApprovalSubmission $submission): bool
    {
        return $this->view($user, $submission);
    }

    public function comment(User $user, ApprovalSubmission $submission): bool
    {
        return $this->view($user, $submission);
    }
}
