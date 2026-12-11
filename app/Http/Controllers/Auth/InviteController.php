<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Invites;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class InviteController extends Controller
{
    public function show(Request $request, User $user)
    {
        abort_unless($request->hasValidSignature(), 403, 'This invite link has expired. Please ask for a new one.');
        if ($user->password_set_at) {
            return redirect()->route('login')->with('status', 'Your password is already set. Please sign in.');
        }

        return view('auth.invite', ['user' => $user, 'action' => $request->fullUrl()]);
    }

    public function store(Request $request, User $user)
    {
        abort_unless($request->hasValidSignature(), 403, 'This invite link has expired. Please ask for a new one.');
        abort_if($user->password_set_at, 403, 'This invite was already used.');

        $request->validate(['password' => ['required', 'confirmed', Password::min(8)]]);

        $user->forceFill([
            'password' => Hash::make($request->password),
            'password_set_at' => now(),
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        Auth::login($user);
        $request->session()->regenerate();

        return redirect('/dashboard')->with('success', 'Welcome to KassCare! Your password is set.');
    }

    /** Owner sends the invite again (e.g. it expired). */
    public function resend(Request $request, User $user)
    {
        $me = $request->user();
        abort_unless($me && ($me->role === 'super_admin' || ((int) $me->facility_id === (int) $user->facility_id && $me->role === 'admin')), 404);
        abort_unless(in_array($user->role, ['caregiver', 'family'], true), 404);

        $sent = Invites::send($user, $me);

        return back()->with($sent ? 'success' : 'error',
            $sent ? "Invite sent again to {$user->email}." : 'The email could not be sent. Please check the address and try again.');
    }
}
