<?php

namespace App\Console\Commands;

use App\Models\Facility;
use App\Services\SpamFacilities;
use Illuminate\Console\Command;

/**
 * php artisan kasscare:spam-facilities           -> only LISTS fake sign-ups
 * php artisan kasscare:spam-facilities --delete  -> removes them (empty ones only)
 */
class CleanSpamFacilities extends Command
{
    protected $signature = 'kasscare:spam-facilities {--delete : Remove the listed fake sign-ups}';

    protected $description = 'List (and optionally remove) fake facility sign-ups that contain web links and have no patients or visits';

    public function handle(SpamFacilities $spam): int
    {
        $found = Facility::orderBy('id')->get()
            ->filter(fn ($f) => $spam->looksLikeSpam($f) && $spam->isEmpty($f));

        if ($found->isEmpty()) {
            $this->info('No fake sign-ups found.');

            return self::SUCCESS;
        }

        $this->table(['ID', 'Name', 'Created'], $found->map(fn ($f) => [
            $f->id,
            mb_substr(strip_tags((string) $f->name), 0, 60),
            optional($f->created_at)->format('Y-m-d'),
        ]));

        if (! $this->option('delete')) {
            $this->line($found->count() . ' fake sign-up(s) found. Nothing was deleted.');
            $this->line('To remove them run: php artisan kasscare:spam-facilities --delete');

            return self::SUCCESS;
        }

        $removed = 0;
        foreach ($found as $facility) {
            $problem = $spam->deleteIfSafe($facility, 'spam clean-up command (name contains a web link)');
            if ($problem) {
                $this->warn("Skipped #{$facility->id}: {$problem}");
            } else {
                $removed++;
            }
        }

        $this->info("Removed {$removed} fake sign-up(s).");

        return self::SUCCESS;
    }
}
