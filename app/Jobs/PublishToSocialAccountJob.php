<?php

namespace App\Jobs;

use App\Models\SocialPublishingDestination;
use App\Services\Publishing\SocialPublishingExecutionService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class PublishToSocialAccountJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [60, 300, 900];
    }

    public function __construct(public readonly int $destinationId) {}

    public function handle(SocialPublishingExecutionService $executionService): void
    {
        $destination = SocialPublishingDestination::with(['job', 'socialAccount'])->find($this->destinationId);
        if (! $destination) {
            return;
        }

        $executionService->executeDestination($destination);
    }
}
