<?php

namespace App\Support;

use App\Models\User;
use App\Notifications\AccountInvite;
use Illuminate\Support\Facades\URL;

class Invites
{
    public static function url(User $user): string
    {
        return URL::temporarySignedRoute('invite.accept', now()->addDays(7), ['user' => $user->id]);
    }

    /** Email the invite. Returns false (and logs) if the email could not be sent. */
    public static function send(User $user, ?User $by = null): bool
    {
        $by ??= auth()->user();
        $facilityName = $user->facility?->name ?? 'Your care team';

        try {
            $user->forceFill(['invited_at' => now()])->save();
            $user->notify(new AccountInvite(static::url($user), $facilityName, $by?->name ?? 'Your administrator'));

            return true;
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }
}
