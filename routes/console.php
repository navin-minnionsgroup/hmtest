<?php

use App\Modules\Notifications\Services\NotificationService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Phase 6 — scheduled guest reminders (§28)
Schedule::call(fn () => app(NotificationService::class)->sendPreArrivalReminders())
    ->dailyAt('09:00')
    ->name('send-pre-arrival-reminders')
    ->withoutOverlapping();

Schedule::call(fn () => app(NotificationService::class)->sendPaymentReminders())
    ->dailyAt('10:00')
    ->name('send-payment-reminders')
    ->withoutOverlapping();
