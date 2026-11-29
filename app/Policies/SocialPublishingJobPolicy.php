<?php

namespace App\Policies;

use App\Models\SocialPublishingJob;
use App\Models\User;

class SocialPublishingJobPolicy
{
    public function view(User $user, SocialPublishingJob $job): bool
    {
        return $user->belongsToOrganization($job->organization_id);
    }

    public function publish(User $user, SocialPublishingJob $job): bool
    {
        if (! $this->view($user, $job)) {
            return false;
        }

        $role = $user->roleInOrganization($job->organization_id);

        return $role ? $role->canManageSocialAccounts() : false;
    }

    public function cancel(User $user, SocialPublishingJob $job): bool
    {
        return $this->publish($user, $job);
    }

    public function retry(User $user, SocialPublishingJob $job): bool
    {
        return $this->publish($user, $job);
    }
}
