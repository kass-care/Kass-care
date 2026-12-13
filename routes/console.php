<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(\Illuminate\Foundation\Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('subscriptions:expire-trials', function () {
    $expired = \App\Models\User::where('subscription_status', 'trialing')
        ->whereNotNull('trial_ends_at')
        ->where('trial_ends_at', '<=', now())
        ->update([
            'subscription_status' => 'inactive',
        ]);

    // Homes on the 30-day trial that did not subscribe.
    $homes = \App\Models\Facility::where('subscription_status', 'trialing')
        ->whereNotNull('trial_ends_at')
        ->where('trial_ends_at', '<=', now())
        ->update(['subscription_status' => 'inactive']);

    $this->info("Expired {$expired} provider trial(s) and {$homes} home trial(s).");
})->purpose('Expire provider and home trials after trial_ends_at');

Schedule::command('subscriptions:expire-trials')->dailyAt('00:15');

Schedule::command('backup:run')->dailyAt('02:00');
Schedule::command('backup:clean')->dailyAt('03:00');
Schedule::command('kasscare:clearinghouse-sync')->everyThirtyMinutes()->withoutOverlapping();
Schedule::command('kasscare:trial-reminders')->dailyAt('16:05'); // about 8 AM Pacific
Schedule::command('kasscare:care-watch')->everyFiveMinutes()->withoutOverlapping(); // late visits and missed meds
Schedule::command('kasscare:health')->dailyAt('15:20'); // about 7:20 AM Pacific: backups, off-site copy, disk, email
