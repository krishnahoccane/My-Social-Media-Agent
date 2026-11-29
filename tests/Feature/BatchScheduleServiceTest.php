<?php

namespace Tests\Feature;

use App\Enums\ContentBatchStatus;
use App\Models\User;
use App\Services\Brand\BrandService;
use App\Services\Content\BatchScheduleService;
use App\Services\Organization\OrganizationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BatchScheduleServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_january_2027_three_batch_windows_match_specification(): void
    {
        $service = app(BatchScheduleService::class);

        $b1 = $service->calculateBatchWindows(2027, 1, 1, 'Asia/Kolkata');
        $this->assertEquals('2027-01-01', $b1['preparation_starts_at']);
        $this->assertEquals('2027-01-05', $b1['preparation_ends_at']);
        $this->assertEquals('2027-01-06', $b1['initial_approval_starts_at']);
        $this->assertEquals('2027-01-10', $b1['initial_approval_ends_at']);
        $this->assertEquals('2027-01-11', $b1['finalization_starts_at']);
        $this->assertEquals('2027-01-15', $b1['finalization_ends_at']);
        $this->assertEquals('2027-01-16', $b1['publishing_starts_at']);
        $this->assertEquals('2027-01-25', $b1['publishing_ends_at']);

        $b2 = $service->calculateBatchWindows(2027, 1, 2, 'Asia/Kolkata');
        $this->assertEquals('2027-01-11', $b2['preparation_starts_at']);
        $this->assertEquals('2027-01-25', $b2['finalization_ends_at']);
        $this->assertEquals('2027-01-26', $b2['publishing_starts_at']);
        $this->assertEquals('2027-02-05', $b2['publishing_ends_at']);

        $b3 = $service->calculateBatchWindows(2027, 1, 3, 'Asia/Kolkata');
        $this->assertEquals('2026-12-21', $b3['preparation_starts_at']);
        $this->assertEquals('2026-12-25', $b3['preparation_ends_at']);
        $this->assertEquals('2026-12-26', $b3['initial_approval_starts_at']);
        $this->assertEquals('2026-12-31', $b3['initial_approval_ends_at']);
        $this->assertEquals('2027-01-01', $b3['finalization_starts_at']);
        $this->assertEquals('2027-01-05', $b3['finalization_ends_at']);
        $this->assertEquals('2027-01-06', $b3['publishing_starts_at']);
        $this->assertEquals('2027-01-15', $b3['publishing_ends_at']);
    }

    public function test_batch_3_handles_february_28_and_leap_year_february_29(): void
    {
        $service = app(BatchScheduleService::class);

        // March 2027 -> preceding month Feb 2027 has 28 days
        $march2027 = $service->calculateBatchWindows(2027, 3, 3, 'UTC');
        $this->assertEquals('2027-02-28', $march2027['initial_approval_ends_at']);

        // March 2028 -> preceding month Feb 2028 is a leap year (29 days)
        $march2028 = $service->calculateBatchWindows(2028, 3, 3, 'UTC');
        $this->assertEquals('2028-02-29', $march2028['initial_approval_ends_at']);

        // December -> January rollover for Batch 2
        $dec2026 = $service->calculateBatchWindows(2026, 12, 2, 'UTC');
        $this->assertEquals('2026-12-26', $dec2026['publishing_starts_at']);
        $this->assertEquals('2027-01-05', $dec2026['publishing_ends_at']);
    }

    public function test_batch_generation_is_idempotent_and_never_auto_approves(): void
    {
        $user = User::factory()->create();
        $org = app(OrganizationService::class)->createOrganization($user, ['name' => 'Batch Org']);
        $brand = app(BrandService::class)->createBrand($org, ['name' => 'Batch Brand', 'timezone' => 'America/New_York'], $user);

        $service = app(BatchScheduleService::class);
        $first = $service->generateBatchesForMonth($brand, 2027, 1, 10);
        $second = $service->generateBatchesForMonth($brand, 2027, 1, 10);

        $this->assertCount(3, $first);
        $this->assertEquals($first[0]->id, $second[0]->id);
        $this->assertDatabaseCount('content_batches', 3);

        // Even during publishing window with 0 posts, status must be NeedsAttention, never Ready
        $status = $service->determineStatus($first[0], Carbon::parse('2027-01-17', 'America/New_York'));
        $this->assertEquals(ContentBatchStatus::NeedsAttention, $status);
    }
}
