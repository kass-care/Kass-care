<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Moves uploads with health or personal information (patient documents,
 * resident photos, compliance documents) from the public folder into the
 * private one. Paths stay the same, so nothing in the database changes.
 * Safe to run more than once.
 */
class SecureFiles extends Command
{
    protected $signature = 'kasscare:secure-files {--go : Actually move the files (without it, only lists them)}';

    protected $description = 'Move uploaded patient files out of the public folder';

    public function handle(): int
    {
        $public = Storage::disk('public');
        $private = Storage::disk('local');
        $moved = 0;
        $found = 0;

        foreach (['patient_documents', 'clients', 'facility-compliance'] as $folder) {
            foreach ($public->allFiles($folder) as $path) {
                $found++;
                if (! $this->option('go')) {
                    $this->line("would move: {$path}");

                    continue;
                }
                if (! $private->exists($path)) {
                    $private->writeStream($path, $public->readStream($path));
                }
                if ($private->exists($path) && $private->size($path) === $public->size($path)) {
                    $public->delete($path);
                    $moved++;
                } else {
                    $this->error("could not copy {$path}; left it where it was");
                }
            }
        }

        $this->info($this->option('go')
            ? "Moved {$moved} of {$found} files to the private folder."
            : "{$found} files would be moved. Run again with --go to move them.");

        return self::SUCCESS;
    }
}
