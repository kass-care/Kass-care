<?php

namespace App\Console\Commands;

use App\Models\Facility;
use App\Models\User;
use App\Notifications\TrialEnding;
use Illuminate\Console\Command;

/** Emails owners 7 days and 1 day before their free trial ends. Runs daily. */
class TrialReminders extends Command
{
    protected $signature = 'kasscare:trial-reminders {--dry-run : Only list who would get an email}';

    protected $description = 'Email facility owners and providers before their free trial ends';

    public function handle(): int
    {
        $plans = config('plans');
        $sent = 0;

        foreach ([7, 1] as $days) {
            $from = now()->addDays($days)->startOfDay();
            $to = now()->addDays($days)->endOfDay();

            // Facilities: email every owner account of the home
            Facility::where('subscription_status', 'trialing')->whereBetween('trial_ends_at', [$from, $to])->get()
                ->each(function (Facility $f) use ($days, $plans, &$sent) {
                    User::where('facility_id', $f->id)->where('role', 'admin')->whereNull('deactivated_at')->get()
                        ->each(function (User $u) use ($days, $plans, &$sent, $f) {
                            $this->line("Facility {$f->name}: {$u->email} ({$days} day(s) left)");
                            if (! $this->option('dry-run')) {
                                $u->notify(new TrialEnding($days, $plans['facility']['name'], $plans['facility']['price_label']));
                            }
                            $sent++;
                        });
                });

            // Providers
            User::where('role', 'provider')->where('subscription_status', 'trialing')->whereNull('deactivated_at')
                ->whereBetween('trial_ends_at', [$from, $to])->get()
                ->each(function (User $u) use ($days, $plans, &$sent) {
                    $plan = $plans[$u->plan] ?? $plans['provider_solo'];
                    $this->line("Provider {$u->email} ({$days} day(s) left)");
                    if (! $this->option('dry-run')) {
                        $u->notify(new TrialEnding($days, $plan['name'], $plan['price_label']));
                    }
                    $sent++;
                });
        }

        $this->info(($this->option('dry-run') ? 'Would send ' : 'Sent ') . "{$sent} reminder(s).");

        return self::SUCCESS;
    }
}
