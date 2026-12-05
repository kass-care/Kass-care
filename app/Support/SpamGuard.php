<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;

/**
 * Stops robots on the public sign-up forms, without bothering real people:
 *  1. a hidden "website" box people never see (robots fill it in),
 *  2. a timer (robots submit in under 3 seconds),
 *  3. no web links or HTML in names (spam bots paste links there).
 * Use with resources/views/partials/spam-guard.blade.php inside the form.
 */
class SpamGuard
{
    public const LINK_PATTERN = '~(https?:|://|www\.|<|>|href|\.ru\b|\.cc\b|\[url)~i';

    /**
     * Returns a reason when the request looks like a robot, or null when it is fine.
     */
    public static function check(Request $request, array $nameFields): ?string
    {
        if (filled($request->input('website'))) {
            return 'honeypot';
        }

        try {
            $started = (int) Crypt::decryptString((string) $request->input('form_started'));
        } catch (\Throwable $e) {
            return 'no timer';
        }
        if (now()->timestamp - $started < 3) {
            return 'too fast';
        }

        foreach ($nameFields as $field) {
            if (self::looksLikeSpamText((string) $request->input($field))) {
                return "link in {$field}";
            }
        }

        return null;
    }

    public static function looksLikeSpamText(?string $text): bool
    {
        return $text !== null && preg_match(self::LINK_PATTERN, $text) === 1;
    }

    /**
     * Log the block and send the robot back with a vague message.
     */
    public static function reject(Request $request, string $reason)
    {
        Log::warning('Sign-up blocked by SpamGuard', [
            'reason' => $reason,
            'ip' => $request->ip(),
            'path' => $request->path(),
        ]);

        return back()->withInput($request->except(['password', 'password_confirmation']))
            ->withErrors(['error' => 'We could not accept this sign-up. Please check the form, wait a moment and try again. Names cannot contain web links.']);
    }
}
