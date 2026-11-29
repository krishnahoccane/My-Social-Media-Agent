<?php

namespace App\Console\Commands;

use App\Services\Research\ResearchScheduleService;
use Illuminate\Console\Command;

class RunScheduledResearchCommand extends Command
{
    protected $signature = 'research:run-scheduled';

    protected $description = 'Dispatch due daily and weekly brand research jobs respecting each brand timezone.';

    public function handle(ResearchScheduleService $scheduleService): int
    {
        $count = $scheduleService->dispatchDueJobs();
        $this->info("Dispatched {$count} scheduled research job(s).");

        return self::SUCCESS;
    }
}
