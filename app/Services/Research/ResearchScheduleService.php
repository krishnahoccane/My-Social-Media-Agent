<?php

namespace App\Services\Research;

use App\Jobs\GenerateWeeklyBrandReportJob;
use App\Jobs\RunDailyBrandResearchJob;
use App\Models\ResearchSchedule;
use Carbon\Carbon;

class ResearchScheduleService
{
    public function dispatchDueJobs(?Carbon $nowUtc = null): int
    {
        $nowUtc = $nowUtc ?: now('UTC');
        $dispatched = 0;

        $schedules = ResearchSchedule::with('brand')
            ->where('is_enabled', true)
            ->get();

        foreach ($schedules as $schedule) {
            $brand = $schedule->brand;
            if (! $brand || ! $brand->is_active) {
                continue;
            }

            $tz = $brand->timezone ?: 'UTC';
            $localNow = $nowUtc->copy()->setTimezone($tz);

            if ($this->isDailyDue($schedule, $localNow)) {
                RunDailyBrandResearchJob::dispatch($brand->id);
                $dispatched++;
            }

            if ($this->isWeeklyDue($schedule, $localNow)) {
                GenerateWeeklyBrandReportJob::dispatch($brand->id);
                $dispatched++;
            }
        }

        return $dispatched;
    }

    protected function isDailyDue(ResearchSchedule $schedule, Carbon $localNow): bool
    {
        if ($schedule->last_daily_run_at && $schedule->last_daily_run_at->copy()->setTimezone($localNow->getTimezone())->isSameDay($localNow)) {
            return false;
        }

        $targetHour = (int) explode(':', $schedule->daily_research_time ?: '06:00')[0];

        return $localNow->hour >= $targetHour;
    }

    protected function isWeeklyDue(ResearchSchedule $schedule, Carbon $localNow): bool
    {
        if ($schedule->last_weekly_run_at && $schedule->last_weekly_run_at->copy()->setTimezone($localNow->getTimezone())->isSameWeek($localNow)) {
            return false;
        }

        $targetDay = strtolower($schedule->weekly_report_day ?: 'monday');
        if (strtolower($localNow->englishDayOfWeek) !== $targetDay) {
            return false;
        }

        $targetHour = (int) explode(':', $schedule->weekly_report_time ?: '08:00')[0];

        return $localNow->hour >= $targetHour;
    }
}
