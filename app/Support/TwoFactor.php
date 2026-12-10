<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

/**
 * Two-step login by emailed code.
 * The code is stored only as a hash. "Remember this device" is an encrypted
 * cookie tied to the user AND their current password, so changing the
 * password forgets every remembered device.
 */
class TwoFactor
{
    public const SESSION_KEY = 'two_factor_passed';
    public const COOKIE = 'kc_trusted_device';

    public static function requiredFor(?User $user): bool
    {
        return $user
            && config('security.two_factor.enabled')
            && in_array($user->role, config('security.two_factor.roles', []), true);
    }

    public static function passed(Request $request, User $user): bool
    {
        if ($request->session()->get(self::SESSION_KEY) === $user->id) {
            return true;
        }

        if (hash_equals(self::deviceToken($user), (string) $request->cookie(self::COOKIE))) {
            $request->session()->put(self::SESSION_KEY, $user->id);

            return true;
        }

        return false;
    }

    public static function sendCode(User $user): void
    {
        $code = (string) random_int(100000, 999999);
        $minutes = (int) config('security.two_factor.code_minutes', 10);

        $user->forceFill([
            'two_factor_code' => Hash::make($code),
            'two_factor_expires_at' => now()->addMinutes($minutes),
            'two_factor_attempts' => 0,
        ])->save();

        Mail::raw(
            "Your KASSCare sign-in code is: {$code}\n\n"
            . "It expires in {$minutes} minutes. If you did not just try to sign in, change your password and tell your administrator.",
            fn ($message) => $message->to($user->email)->subject("KASSCare sign-in code: {$code}")
        );
    }

    public static function hasLiveCode(User $user): bool
    {
        return $user->two_factor_code && $user->two_factor_expires_at && now()->lt($user->two_factor_expires_at);
    }

    /**
     * Returns true when the code is right. Counts wrong tries.
     */
    public static function check(User $user, string $code): bool
    {
        if (! self::hasLiveCode($user)) {
            return false;
        }

        if (Hash::check(trim($code), $user->two_factor_code)) {
            $user->forceFill([
                'two_factor_code' => null,
                'two_factor_expires_at' => null,
                'two_factor_attempts' => 0,
            ])->save();

            return true;
        }

        $user->forceFill(['two_factor_attempts' => (int) $user->two_factor_attempts + 1])->save();

        return false;
    }

    public static function tooManyAttempts(User $user): bool
    {
        return (int) $user->two_factor_attempts >= (int) config('security.two_factor.max_attempts', 5);
    }

    public static function rememberDevice(User $user): void
    {
        $days = (int) config('security.two_factor.remember_days', 30);
        Cookie::queue(self::COOKIE, self::deviceToken($user), $days * 24 * 60, null, null, null, true, false, 'lax');
    }

    private static function deviceToken(User $user): string
    {
        return hash_hmac('sha256', $user->id . '|' . $user->getAuthPassword(), (string) config('app.key'));
    }
}
