<?php

namespace App\Console\Commands;

use App\Services\Approval\ClientReviewPortalService;
use Illuminate\Console\Command;

class ApprovalsExpireInvitationsCommand extends Command
{
    protected $signature = 'approvals:expire-invitations';
    protected $description = 'Mark expired client review invitations as expired';

    public function handle(ClientReviewPortalService $portalService): int
    {
        $expired = $portalService->expireStaleInvitations();
        $this->info("Expired {$expired} client review invitation(s).");

        return self::SUCCESS;
    }
}
