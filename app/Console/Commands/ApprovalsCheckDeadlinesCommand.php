<?php

namespace App\Console\Commands;

use App\Jobs\CheckApprovalDeadlinesJob;
use Illuminate\Console\Command;

class ApprovalsCheckDeadlinesCommand extends Command
{
    protected $signature = 'approvals:check-deadlines';
    protected $description = 'Flag overdue approval submissions without altering approval decisions';

    public function handle(): int
    {
        CheckApprovalDeadlinesJob::dispatchSync();
        $this->info('Checked approval deadlines.');

        return self::SUCCESS;
    }
}
