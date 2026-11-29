<?php

namespace App\Console\Commands;

use App\Enums\PublishingDestinationStatus;
use App\Jobs\PublishToSocialAccountJob;
use App\Models\SocialPublishingDestination;
use Illuminate\Console\Command;

class PublishingDispatchDueCommand extends Command
{
    protected $signature = 'publishing:dispatch-due';
    protected $description = 'Dispatch due scheduled social publishing destinations to the queue';

    public function handle(): int
    {
        $due = SocialPublishingDestination::where('status', PublishingDestinationStatus::Scheduled->value)
            ->where('scheduled_at_utc', '<=', now('UTC'))
            ->get();

        foreach ($due as $destination) {
            $destination->update(['status' => PublishingDestinationStatus::Queued->value]);
            PublishToSocialAccountJob::dispatch($destination->id);
        }

        $this->info("Dispatched {$due->count()} due publishing destination(s).");

        return self::SUCCESS;
    }
}
