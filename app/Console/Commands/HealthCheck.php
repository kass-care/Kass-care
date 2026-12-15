<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

/**
 * Every morning: is the database answering, is last night's backup there,
 * did the off-site copy work, is there disk space left, is the backup
 * encrypted? Emails the KassCare team only when something needs fixing
 * (and an "all good" note on Mondays).
 */
class HealthCheck extends Command
{
    protected $signature = 'kasscare:health {--email : Always send the email, even if all is fine}';

    protected $description = 'Check backups, off-site copy, disk space and database; email if anything is wrong';

    public function handle(): int
    {
        $problems = [];
        $ok = [];

        // Database
        try {
            DB::select('select 1');
            $ok[] = 'Database answers.';
        } catch (\Throwable $e) {
            $problems[] = 'The database is not answering.';
        }

        // Last night's backup
        $disk = Storage::disk('local');
        $folder = config('backup.backup.name');
        $zips = collect($disk->exists($folder) ? $disk->files($folder) : [])->filter(fn ($f) => str_ends_with($f, '.zip'));
        if ($zips->isEmpty()) {
            $problems[] = 'No backup found on the server.';
        } else {
            $newest = $zips->sortByDesc(fn ($f) => $disk->lastModified($f))->first();
            $ageH = (time() - $disk->lastModified($newest)) / 3600;
            $sizeMb = round($disk->size($newest) / 1048576, 1);
            if ($ageH > config('monitoring.backup_max_age_hours', 26)) {
                $problems[] = 'The newest backup is ' . round($ageH) . ' hours old (it should be made every night).';
            } else {
                $ok[] = "Last backup: {$sizeMb} MB, " . round($ageH) . ' hours ago.';
            }
            if ($sizeMb > 2000) {
                $problems[] = "The backup is very large ({$sizeMb} MB). Please check what is inside.";
            }
        }
        if (! config('backup.backup.password')) {
            $problems[] = 'Backups are not encrypted yet (BACKUP_ARCHIVE_PASSWORD is not set).';
        }

        // Off-site copy (only once it has been set up)
        $log = config('monitoring.offsite_log');
        if ($log && is_readable($log)) {
            $last = collect(file($log, FILE_IGNORE_NEW_LINES))->reverse()->first(fn ($l) => str_starts_with($l, 'OK:') || str_contains($l, 'ERROR'));
            $ageH = (time() - filemtime($log)) / 3600;
            if (! $last || str_contains($last, 'ERROR') || $ageH > 26) {
                $problems[] = 'The off-site backup copy did not run or failed last night.';
            } else {
                $ok[] = 'Off-site copy: ' . $last;
            }
        } else {
            $problems[] = 'Off-site backup copies are not set up yet.';
        }

        // Disk space
        $free = @disk_free_space(base_path());
        $total = @disk_total_space(base_path());
        if ($free && $total) {
            $pct = round(100 * $free / $total);
            $line = "Disk space free: {$pct}% (" . round($free / 1073741824, 1) . ' GB).';
            if ($pct < config('monitoring.disk_min_free_percent', 15)) {
                $problems[] = $line;
            } else {
                $ok[] = $line;
            }
        }

        // Email settings
        // Supabase public API must not reach any table.
        try {
            $lock = \App\Console\Commands\LockDatabase::lock(true);
            if ($lock && $lock['fixed']) {
                \App\Console\Commands\LockDatabase::lock();
                $problems[] = count($lock['fixed']) . ' database table(s) were open to the Supabase public API and have now been locked: ' . implode(', ', array_slice($lock['fixed'], 0, 10)) . '.';
            }
        } catch (\Throwable $e) {
            $problems[] = 'Could not check the database lock: ' . strtok($e->getMessage(), "\n");
        }

        if (in_array(config('mail.default'), ['log', 'array'], true)) {
            $problems[] = 'Email is switched off (MAIL_MAILER=' . config('mail.default') . '): customers get no emails.';
        }

        foreach ($problems as $p) {
            $this->error($p);
        }
        foreach ($ok as $o) {
            $this->info($o);
        }

        $send = $this->option('email') || $problems || now(config('app.local_timezone'))->isMonday();
        if ($send && config('monitoring.alert_email')) {
            $body = ($problems ? "Needs attention:\n- " . implode("\n- ", $problems) . "\n\n" : "Everything is fine.\n\n")
                . ($ok ? "Working:\n- " . implode("\n- ", $ok) . "\n" : '');
            try {
                Mail::raw($body, fn ($m) => $m->to(config('monitoring.alert_email'))
                    ->subject($problems ? 'KassCare health check: ' . count($problems) . ' thing(s) need attention' : 'KassCare health check: all good'));
            } catch (\Throwable $e) {
                $this->error('Could not send the email: ' . $e->getMessage());
            }
        }

        return $problems ? self::FAILURE : self::SUCCESS;
    }
}
