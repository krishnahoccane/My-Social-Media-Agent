<?php

namespace App\Policies;

use App\Models\SocialAnalyticsReport;
use App\Models\User;

class SocialAnalyticsReportPolicy
{
    public function view(User $user, SocialAnalyticsReport $report): bool
    {
        return $user->belongsToOrganization($report->organization_id);
    }

    public function delete(User $user, SocialAnalyticsReport $report): bool
    {
        if (! $this->view($user, $report)) {
            return false;
        }

        $role = $user->roleInOrganization($report->organization_id);

        return $role ? $role->canManageBrands() : false;
    }
}
