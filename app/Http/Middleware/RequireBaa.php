<?php

namespace App\Http\Middleware;

use App\Models\LegalAcceptance;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

/**
 * Facility owners and providers must accept the current Business Associate
 * Agreement before they use KassCare (HIPAA). Others are never blocked.
 */
class RequireBaa
{
    private const ALLOWED = [
        'legal.*', 'logout', 'two-factor.*', 'security.idle-ping', 'terms', 'privacy',
        'verification.*', 'password.*', 'profile.*',
    ];

    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (! $user
            || ! in_array($user->role, config('legal.baa.roles', []), true)
            || $request->routeIs(...self::ALLOWED)
            || $request->expectsJson()
            || ! $this->tableReady()
            || LegalAcceptance::hasCurrentBaa($user)) {
            return $next($request);
        }

        if ($request->isMethod('GET')) {
            $request->session()->put('url.intended', $request->fullUrl());
        }

        return redirect()->route('legal.baa.accept');
    }

    private function tableReady(): bool
    {
        static $ready = null;

        return $ready ??= Schema::hasTable('legal_acceptances');
    }
}
