<?php

namespace App\Console\Commands;

use App\Models\Facility;
use App\Models\User;
use App\Notifications\TrialRestarted;
use Illuminate\Console\Command;

/**
 * Give facilities that signed up but never got going (stuck at the old
 * payment wall) a fresh free trial, and email their owners.
 * Shows the list first; add --go to actually do it.
 */
class RestartTrials extends Command
{
    protected $signature = 'kasscare:restart-trials
        {--facility=* : Only these facility IDs}
        {--days=30 : Length of the new trial}
        {--go : Make the change and send the emails (otherwise just list)}';

    protected $description = 'Restart free trials for facilities stuck in pending, and email the owners';

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $q = Facility::query();
        if ($ids = $this->option('facility')) {
            $q->whereIn('id', $ids);
        } else {
            $q->whereIn('subscription_status', ['pending', 'inactive']);
        }
        $facilities = $q->orderBy('id')->get();

        if ($facilities->isEmpty()) {
            $this->info('No facilities to restart.');

            return self::SUCCESS;
        }

        $this->table(['ID', 'Facility', 'Status', 'Owners'], $facilities->map(fn ($f) => [
            $f->id, $f->name, $f->subscription_status,
            User::where('facility_id', $f->id)->where('role', 'admin')->pluck('email')->implode(', ') ?: '(no owner account)',
        ]));

        if (! $this->option('go')) {
            $this->warn('Nothing changed. Run again with --go to start the trials and send the emails.');

            return self::SUCCESS;
        }

        foreach ($facilities as $f) {
            $ends = now()->addDays($days);
            $f->forceFill(['subscription_status' => 'trialing', 'trial_ends_at' => $ends, 'subscription_starts_at' => now(), 'subscription_ends_at' => $ends])->save();
            foreach (User::where('facility_id', $f->id)->where('role', 'admin')->whereNull('deactivated_at')->get() as $u) {
                $u->forceFill(['subscription_status' => 'trialing', 'trial_ends_at' => $ends])->save();
                try {
                    $u->notify(new TrialRestarted($days, $f->name));
                    $this->line("Emailed {$u->email}");
                } catch (\Throwable $e) {
                    report($e);
                    $this->error("Could not email {$u->email}: {$e->getMessage()}");
                }
            }
        }
        $this->info("Started {$days}-day trials for {$facilities->count()} facilit(y/ies).");

        return self::SUCCESS;
    }
}
