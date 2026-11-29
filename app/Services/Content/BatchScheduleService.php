<?php

namespace App\Services\Content;

use App\Enums\ContentBatchStatus;
use App\Models\Brand;
use App\Models\ContentBatch;
use Carbon\Carbon;
use InvalidArgumentException;

class BatchScheduleService
{
    /**
     * Dynamically calculate stage boundaries for Batch 1, 2, or 3 of a given publishing year/month.
     *
     * @return array{
     *   batch_number: int,
     *   publishing_period_key: string,
     *   timezone: string,
     *   preparation_starts_at: string,
     *   preparation_ends_at: string,
     *   initial_approval_starts_at: string,
     *   initial_approval_ends_at: string,
     *   finalization_starts_at: string,
     *   finalization_ends_at: string,
     *   publishing_starts_at: string,
     *   publishing_ends_at: string
     * }
     */
    public function calculateBatchWindows(int $year, int $month, int $batchNumber, string $timezone = 'UTC'): array
    {
        if (! in_array($batchNumber, [1, 2, 3], true)) {
            throw new InvalidArgumentException('Batch number must be 1, 2, or 3.');
        }

        $anchor = Carbon::create($year, $month, 1, 0, 0, 0, $timezone);
        $periodKey = sprintf('%04d-%02d-B%d', $year, $month, $batchNumber);

        if ($batchNumber === 1) {
            return [
                'batch_number' => 1,
                'publishing_period_key' => $periodKey,
                'timezone' => $timezone,
                'preparation_starts_at' => $anchor->copy()->day(1)->toDateString(),
                'preparation_ends_at' => $anchor->copy()->day(5)->toDateString(),
                'initial_approval_starts_at' => $anchor->copy()->day(6)->toDateString(),
                'initial_approval_ends_at' => $anchor->copy()->day(10)->toDateString(),
                'finalization_starts_at' => $anchor->copy()->day(11)->toDateString(),
                'finalization_ends_at' => $anchor->copy()->day(15)->toDateString(),
                'publishing_starts_at' => $anchor->copy()->day(16)->toDateString(),
                'publishing_ends_at' => $anchor->copy()->day(25)->toDateString(),
            ];
        }

        if ($batchNumber === 2) {
            $nextMonth = $anchor->copy()->addMonthNoOverflow();

            return [
                'batch_number' => 2,
                'publishing_period_key' => $periodKey,
                'timezone' => $timezone,
                'preparation_starts_at' => $anchor->copy()->day(11)->toDateString(),
                'preparation_ends_at' => $anchor->copy()->day(15)->toDateString(),
                'initial_approval_starts_at' => $anchor->copy()->day(16)->toDateString(),
                'initial_approval_ends_at' => $anchor->copy()->day(20)->toDateString(),
                'finalization_starts_at' => $anchor->copy()->day(21)->toDateString(),
                'finalization_ends_at' => $anchor->copy()->day(25)->toDateString(),
                'publishing_starts_at' => $anchor->copy()->day(26)->toDateString(),
                'publishing_ends_at' => $nextMonth->copy()->day(5)->toDateString(),
            ];
        }

        // Batch 3: Publishing 6-15 of current month; Preparation & Initial Approval in preceding month
        $prevMonth = $anchor->copy()->subMonthNoOverflow();

        return [
            'batch_number' => 3,
            'publishing_period_key' => $periodKey,
            'timezone' => $timezone,
            'preparation_starts_at' => $prevMonth->copy()->day(21)->toDateString(),
            'preparation_ends_at' => $prevMonth->copy()->day(25)->toDateString(),
            'initial_approval_starts_at' => $prevMonth->copy()->day(26)->toDateString(),
            'initial_approval_ends_at' => $prevMonth->copy()->endOfMonth()->toDateString(),
            'finalization_starts_at' => $anchor->copy()->day(1)->toDateString(),
            'finalization_ends_at' => $anchor->copy()->day(5)->toDateString(),
            'publishing_starts_at' => $anchor->copy()->day(6)->toDateString(),
            'publishing_ends_at' => $anchor->copy()->day(15)->toDateString(),
        ];
    }

    /**
     * Idempotently generate all 3 batches for a brand and publishing month.
     *
     * @return list<ContentBatch>
     */
    public function generateBatchesForMonth(Brand $brand, int $year, int $month, int $targetPostCount = 10): array
    {
        $timezone = $brand->timezone ?: 'UTC';
        $batches = [];

        foreach ([1, 2, 3] as $num) {
            $windows = $this->calculateBatchWindows($year, $month, $num, $timezone);

            $batch = ContentBatch::firstOrCreate(
                [
                    'brand_id' => $brand->id,
                    'publishing_period_key' => $windows['publishing_period_key'],
                ],
                array_merge($windows, [
                    'organization_id' => $brand->organization_id,
                    'target_post_count' => $targetPostCount,
                    'status' => ContentBatchStatus::Upcoming->value,
                ])
            );

            $batches[] = $batch;
        }

        return $batches;
    }

    public function determineStatus(ContentBatch $batch, ?Carbon $nowLocal = null): ContentBatchStatus
    {
        $tz = $batch->timezone ?: 'UTC';
        $today = ($nowLocal ?: now($tz))->copy()->startOfDay();
        $entryCount = $batch->entries()->where('planning_status', '!=', 'archived')->count();

        if ($today->gt($batch->publishing_ends_at)) {
            return $entryCount > 0 ? ContentBatchStatus::Completed : ContentBatchStatus::NeedsAttention;
        }

        if ($today->betweenIncluded($batch->publishing_starts_at, $batch->publishing_ends_at)) {
            return $entryCount >= $batch->target_post_count
                ? ContentBatchStatus::Ready
                : ContentBatchStatus::NeedsAttention;
        }

        if ($today->betweenIncluded($batch->finalization_starts_at, $batch->finalization_ends_at)) {
            return ContentBatchStatus::Finalization;
        }

        if ($today->betweenIncluded($batch->initial_approval_starts_at, $batch->initial_approval_ends_at)) {
            return ContentBatchStatus::AwaitingInitialApproval;
        }

        if ($today->betweenIncluded($batch->preparation_starts_at, $batch->preparation_ends_at)) {
            return ContentBatchStatus::Preparing;
        }

        return ContentBatchStatus::Upcoming;
    }
}
