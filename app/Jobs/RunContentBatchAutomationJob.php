<?php

namespace App\Jobs;

use App\Enums\ContentBatchStatus;
use App\Models\Brand;
use App\Models\ContentBatch;
use App\Notifications\ResearchNotification;
use App\Services\Content\BatchScheduleService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RunContentBatchAutomationJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public readonly int $brandId
    ) {}

    public function uniqueId(): string
    {
        return 'content-batch-automation-' . $this->brandId . '-' . now()->format('Y-m-d');
    }

    public function handle(BatchScheduleService $batchService): void
    {
        $brand = Brand::with('organization.owner')->find($this->brandId);
        if (! $brand || ! $brand->is_active) {
            return;
        }

        $tz = $brand->timezone ?: 'UTC';
        $localNow = now($tz);

        // Ensure current and next month's 3-batch schedules exist idempotently
        $batchService->generateBatchesForMonth($brand, $localNow->year, $localNow->month);
        $nextMonth = $localNow->copy()->addMonthNoOverflow();
        $batchService->generateBatchesForMonth($brand, $nextMonth->year, $nextMonth->month);

        $batches = ContentBatch::forBrand($brand)->get();
        foreach ($batches as $batch) {
            $computedStatus = $batchService->determineStatus($batch, $localNow);
            if ($batch->status !== $computedStatus) {
                $batch->update(['status' => $computedStatus->value]);
            }

            if ($computedStatus === ContentBatchStatus::Preparing && $brand->organization->owner) {
                $exists = $brand->organization->owner->notifications()
                    ->where('data->event_key', 'batch_preparing_' . $batch->publishing_period_key)
                    ->exists();

                if (! $exists) {
                    $brand->organization->owner->notify(new ResearchNotification(
                        'batch_preparing_' . $batch->publishing_period_key,
                        "Batch Preparation Open: {$brand->name}",
                        "Batch {$batch->publishing_period_key} is now in its preparation window ({$batch->preparation_starts_at->toDateString()} – {$batch->preparation_ends_at->toDateString()}).",
                        $brand->id,
                        route('content.batches.show', $batch)
                    ));
                }
            }
        }
    }
}
