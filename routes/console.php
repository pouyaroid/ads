<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

\Illuminate\Support\Facades\Schedule::command('ads:backup')
    ->timezone('Asia/Tehran')
    ->twiceDaily(0, 12)
    ->withoutOverlapping(30)
    ->appendOutputTo(storage_path('logs/ads-backup.log'));

\Illuminate\Support\Facades\Schedule::command('ads:sync-stats')
    ->everyFiveMinutes()
    ->withoutOverlapping(60)
    ->appendOutputTo(storage_path('logs/ads-stats.log'));

\Illuminate\Support\Facades\Schedule::call(fn () => app(\App\Services\CheckoutAlerts::class)->retry())
    ->name('campaign-payment-notices')->everyMinute()->withoutOverlapping(25);
