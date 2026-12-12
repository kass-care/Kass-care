<?php

namespace App\Http\Middleware;

use App\Models\Facility;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckSubscription
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth()->user();

        if (!$user) {
            return redirect()->route('login');
        }

        if ($user->role === 'super_admin') {
            return $next($request);
        }

        $allowedStatuses = ['active', 'trialing'];

        if ($user->role === 'admin') {
            if (
                $request->routeIs('admin.dashboard') ||
                $request->routeIs('dashboard') ||
                $request->routeIs('billing.*') ||
                $request->routeIs('facility.admin.home') ||
                $request->is('admin/dashboard') ||
                $request->is('billing') ||
                $request->is('billing/*') ||
                $request->is('facility-admin/home')
            ) {
                return $next($request);
            }
        }

        // Facility owners ride on their facility's subscription. Providers pay
        // for their own plan, so a facility's plan never unlocks a provider.
        $facilityId = $user->role === 'provider' ? null : ($user->facility_id ?? null);

        if ($facilityId) {
            $facility = Facility::find($facilityId);
            $status = $facility->subscription_status ?? 'inactive';

            if ($status === 'active') {
                return $next($request);
            }
            if ($status === 'trialing' && (! $facility->trial_ends_at || now()->lessThanOrEqualTo($facility->trial_ends_at))) {
                return $next($request);
            }
            // A paid owner subscription (Stripe) also keeps the home open.
            if (($user->subscription_status ?? null) === 'active') {
                return $next($request);
            }
            if ($facility) {
                // Trial over and nothing paid.
                return redirect()->route('billing.notice');
            }
        }

        if (in_array(($user->subscription_status ?? 'inactive'), $allowedStatuses, true)) {
            if (($user->subscription_status ?? null) === 'trialing') {
                if (!$user->trial_ends_at || now()->lessThanOrEqualTo($user->trial_ends_at)) {
                    return $next($request);
                }
            } else {
                return $next($request);
            }
        }

        return redirect()->route('billing.notice');
    }
}
