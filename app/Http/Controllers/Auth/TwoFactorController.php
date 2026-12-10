<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\TwoFactor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

class TwoFactorController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();

        if (! TwoFactor::requiredFor($user) || TwoFactor::passed($request, $user)) {
            return redirect()->intended('/');
        }

        $error = null;
        if (! TwoFactor::hasLiveCode($user)) {
            try {
                TwoFactor::sendCode($user);
            } catch (\Throwable $e) {
                report($e);
                $error = 'We could not email your code. Please try "Send a new code", or contact KASSCare support.';
            }
        }

        return view('auth.two-factor', [
            'email' => $user->email,
            'rememberDays' => (int) config('security.two_factor.remember_days', 30),
            'sendError' => $error,
        ]);
    }

    public function verify(Request $request)
    {
        $request->validate([
            'code' => ['required', 'digits:6'],
        ], [
            'code.required' => 'Type the 6-digit code from your email.',
            'code.digits' => 'The code is 6 numbers.',
        ]);

        $user = $request->user();

        if (TwoFactor::tooManyAttempts($user)) {
            return $this->signOut($request, 'Too many wrong codes. For safety you were signed out. Sign in again to get a new code.');
        }

        if (! TwoFactor::check($user, $request->input('code'))) {
            if (TwoFactor::tooManyAttempts($user)) {
                return $this->signOut($request, 'Too many wrong codes. For safety you were signed out. Sign in again to get a new code.');
            }

            return back()->withErrors(['code' => 'That code is wrong or has expired. Check the newest email, or send a new code.']);
        }

        $request->session()->regenerate();
        $request->session()->put(TwoFactor::SESSION_KEY, $user->id);

        if ($request->boolean('remember_device')) {
            TwoFactor::rememberDevice($user);
        }

        return redirect()->intended('/');
    }

    public function resend(Request $request)
    {
        $user = $request->user();
        $key = 'two-factor-resend:' . $user->id;

        if (RateLimiter::tooManyAttempts($key, 3)) {
            return back()->withErrors(['code' => 'Please wait a few minutes before asking for another code.']);
        }
        RateLimiter::hit($key, 600);

        try {
            TwoFactor::sendCode($user);
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors(['code' => 'We could not email your code. Please contact KASSCare support.']);
        }

        return back()->with('status', 'A new code is on its way to ' . $user->email . '.');
    }

    private function signOut(Request $request, string $message)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', $message);
    }
}
