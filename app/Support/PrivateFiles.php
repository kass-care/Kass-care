<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Uploads with health or personal information are kept in the private
 * folder (storage/app/private), which the web server never serves.
 * KassCare hands them out only to signed-in people allowed to see them.
 * Older files may still be in the public folder until
 * `php artisan kasscare:secure-files` moves them.
 */
class PrivateFiles
{
    public const DISK = 'local';

    public static function store(UploadedFile $file, string $folder): string
    {
        return $file->store($folder, self::DISK);
    }

    /** Which disk holds this file (private first, then the old public place). */
    public static function diskFor(?string $path): ?string
    {
        if (! $path) {
            return null;
        }
        foreach ([self::DISK, 'public'] as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                return $disk;
            }
        }

        return null;
    }

    public static function response(?string $path, ?string $downloadName = null, bool $inline = false)
    {
        $disk = self::diskFor($path);
        abort_unless($disk, 404, 'File not found.');
        $headers = ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'];

        return $inline
            ? Storage::disk($disk)->response($path, $downloadName, $headers)
            : Storage::disk($disk)->download($path, $downloadName, $headers);
    }

    public static function delete(?string $path): void
    {
        if ($disk = self::diskFor($path)) {
            Storage::disk($disk)->delete($path);
        }
    }
}
