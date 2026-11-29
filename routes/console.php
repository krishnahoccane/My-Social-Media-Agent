<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('research:run-scheduled')
    ->hourly()
    ->withoutOverlapping();

Schedule::command('content:run-batch-automation')
    ->daily()
    ->withoutOverlapping();

Schedule::command('approvals:send-reminders')
    ->hourly()
    ->withoutOverlapping();

Schedule::command('approvals:check-deadlines')
    ->hourly()
    ->withoutOverlapping();

Schedule::command('approvals:expire-invitations')
    ->daily()
    ->withoutOverlapping();

Schedule::command('publishing:dispatch-due')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command('publishing:check-tokens')
    ->hourly()
    ->withoutOverlapping();

Schedule::command('publishing:reconcile-status')
    ->everyFiveMinutes()
    ->withoutOverlapping();

Schedule::command('analytics:sync')
    ->dailyAt('02:00')
    ->withoutOverlapping();

Schedule::command('analytics:send-reports')
    ->hourly()
    ->withoutOverlapping();
