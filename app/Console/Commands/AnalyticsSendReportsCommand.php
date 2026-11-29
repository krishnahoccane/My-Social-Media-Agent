<?php

namespace App\Console\Commands;

use App\Models\SocialAnalyticsReportSchedule;
use App\Models\User;
use App\Notifications\ApprovalNotification;
use App\Services\Analytics\SocialAnalyticsReportService;
use Illuminate\Console\Command;

class AnalyticsSendReportsCommand extends Command
{
    protected $signature = 'analytics:send-reports';
    protected $description = 'Generate and deliver scheduled analytics reports with duplicate prevention';

    public function handle(SocialAnalyticsReportService $reportService): int
    {
        $sent = 0;
        SocialAnalyticsReportSchedule::where('is_enabled', true)->with('brand.organization')->chunkById(50, function ($schedules) use ($reportService, &$sent): void {
            foreach ($schedules as $schedule) {
                if (! $schedule->brand) {
                    continue;
                }
                $tz = $schedule->timezone ?: ($schedule->brand->timezone ?: 'UTC');
                $localToday = now('UTC')->setTimezone($tz)->toDateString();

                if ($schedule->last_sent_local_date?->toDateString() === $localToday) {
                    continue;
                }

                $end = now($tz)->copy();
                $start = $schedule->frequency === 'monthly' ? $end->copy()->subDays(30) : $end->copy()->subDays(7);

                $report = $reportService->generateReport(
                    $schedule->brand->organization,
                    $schedule->brand,
                    $start,
                    $end,
                    $schedule->frequency,
                    "{$schedule->name} ({$localToday})"
                );

                $recipientIds = $schedule->recipients ?: [];
                $users = empty($recipientIds) ? collect() : User::whereIn('id', $recipientIds)->get();
                foreach ($users as $user) {
                    $user->notify(new ApprovalNotification(
                        eventKey: 'scheduled_analytics_report',
                        title: $report->title,
                        message: "Your scheduled {$schedule->frequency} analytics report for {$schedule->brand->name} is ready.",
                        brandId: $schedule->brand_id,
                        actionUrl: route('analytics.reports'),
                        channels: ['database']
                    ));
                }

                $schedule->update([
                    'last_sent_local_date' => $localToday,
                    'last_sent_at' => now(),
                ]);
                $sent++;
            }
        });

        $this->info("Processed {$sent} scheduled analytics report(s).");

        return self::SUCCESS;
    }
}
