<?php

namespace Tests\Feature;

use App\Enums\ApprovalStatus;
use App\Enums\ContentFormat;
use App\Enums\SocialPlatform;
use App\Jobs\CheckApprovalDeadlinesJob;
use App\Models\ApprovalNotificationLog;
use App\Models\User;
use App\Services\Approval\ApprovalDeadlineService;
use App\Services\Approval\ApprovalNotificationService;
use App\Services\Approval\ApprovalSubmissionService;
use App\Services\Approval\Contracts\WhatsAppChannelInterface;
use App\Services\Brand\BrandService;
use App\Services\Content\BatchScheduleService;
use App\Services\Content\ContentCalendarService;
use App\Services\Organization\OrganizationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ApprovalBatchAndNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_three_batch_windows_leap_year_dec_jan_and_reminder_deduplication(): void
    {
        $batchService = app(BatchScheduleService::class);

        // Leap year Feb 2028 -> Batch 3 initial approval Jan 26-31; March 2028 Batch 3 initial approval Feb 26-29
        $mar2028B3 = $batchService->calculateBatchWindows(2028, 3, 3, 'America/New_York');
        $this->assertEquals('2028-02-26', $mar2028B3['initial_approval_starts_at']);
        $this->assertEquals('2028-02-29', $mar2028B3['initial_approval_ends_at']);

        // Non-leap year March 2027 -> Batch 3 initial approval Feb 26-28
        $mar2027B3 = $batchService->calculateBatchWindows(2027, 3, 3, 'UTC');
        $this->assertEquals('2027-02-28', $mar2027B3['initial_approval_ends_at']);

        // January 2027 Batch 3 -> Dec 26-31, 2026 initial approval, Jan 1-5, 2027 finalization
        $jan2027B3 = $batchService->calculateBatchWindows(2027, 1, 3, 'UTC');
        $this->assertEquals('2026-12-26', $jan2027B3['initial_approval_starts_at']);
        $this->assertEquals('2026-12-31', $jan2027B3['initial_approval_ends_at']);
        $this->assertEquals('2027-01-01', $jan2027B3['finalization_starts_at']);
        $this->assertEquals('2027-01-05', $jan2027B3['finalization_ends_at']);

        // Setup brand + batch + pending submission + mocked WhatsApp
        Notification::fake();
        $whatsAppSent = [];
        $this->app->bind(WhatsAppChannelInterface::class, function () use (&$whatsAppSent) {
            return new class($whatsAppSent) implements WhatsAppChannelInterface {
                public function __construct(public array &$sent) {}
                public function isConfigured(): bool { return true; }
                public function send(string $recipient, string $message): void
                {
                    $this->sent[] = [$recipient, $message];
                }
            };
        });

        $owner = User::factory()->create();
        $org = app(OrganizationService::class)->createOrganization($owner, ['name' => 'Batch Org']);
        $brand = app(BrandService::class)->createBrand($org, ['name' => 'Chrono', 'timezone' => 'America/New_York'], $owner);

        $batches = $batchService->generateBatchesForMonth($brand, 2027, 1, 5);
        $batch1 = $batches[0]; // Initial approval Jan 6-10, 2027

        $entry = app(ContentCalendarService::class)->createEntry($brand, [
            'title' => 'Batch 1 Post',
            'content_batch_id' => $batch1->id,
            'platform' => SocialPlatform::Instagram->value,
            'content_format' => ContentFormat::SingleImage->value,
            'content_idea' => 'Scheduled batch post copy',
            'planned_publish_date' => '2027-01-18',
            'planned_publish_time' => '10:00',
        ], $owner);

        $submission = app(ApprovalSubmissionService::class)->submitFromCalendarEntry($entry, $owner);

        // Inside initial_approval window (Jan 7, 2027 10:00 AM EST)
        $nowUtc = Carbon::create(2027, 1, 7, 15, 0, 0, 'UTC');
        $deadlineService = app(ApprovalDeadlineService::class);
        $this->assertEquals('initial_approval', $deadlineService->activeApprovalWindow($batch1, $nowUtc));

        $notificationService = app(ApprovalNotificationService::class);
        $firstRun = $notificationService->sendDailyBatchReminder($batch1, $nowUtc);
        $secondRun = $notificationService->sendDailyBatchReminder($batch1, $nowUtc);

        // Deduplicated on same local date
        $this->assertEquals(1, $firstRun);
        $this->assertEquals(0, $secondRun);
        $this->assertEquals(1, ApprovalNotificationLog::count());

        // Overdue deadline check flags overdue_notified_at without auto-approving or auto-rejecting
        $submission->update(['due_at' => now('UTC')->subHour()]);
        CheckApprovalDeadlinesJob::dispatchSync();
        $submission->refresh();
        $this->assertNotNull($submission->overdue_notified_at);
        $this->assertEquals(ApprovalStatus::Submitted, $submission->status);
    }
}
