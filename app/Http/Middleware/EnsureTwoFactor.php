<?php

namespace App\Http\Middleware;

use App\Support\TwoFactor;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * After the password, staff with a protected role must enter the emailed
 * code before they can see anything (config/security.php two_factor).
 */
class EnsureTwoFactor
{
    private array $allowed = [
        'two-factor.*',
        'logout',
        'login',
        'password.*',
        'security.idle-ping',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user
            && TwoFactor::requiredFor($user)
            && ! $request->routeIs(...$this->allowed)
            && ! TwoFactor::passed($request, $user)) {

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Enter your sign-in code first.'], 403);
            }

            if ($request->isMethod('GET')) {
                $request->session()->put('url.intended', $request->fullUrl());
            }

            return redirect()->route('two-factor.show');
        }

        return $next($request);
    }
}
