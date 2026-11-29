<?php

namespace App\Console\Commands;

use App\Jobs\RunContentBatchAutomationJob;
use App\Models\Brand;
use Illuminate\Console\Command;

class RunContentBatchAutomationCommand extends Command
{
    protected $signature = 'content:run-batch-automation';

    protected $description = 'Generate upcoming 3-batch monthly schedules and send preparation reminders per brand timezone.';

    public function handle(): int
    {
        $brands = Brand::active()->get(['id']);
        foreach ($brands as $brand) {
            RunContentBatchAutomationJob::dispatch($brand->id);
        }

        $this->info("Dispatched batch automation for {$brands->count()} active brand(s).");

        return self::SUCCESS;
    }
}
