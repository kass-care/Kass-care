<?php

namespace App\Http\Middleware;

use App\Support\Tenant;
use Closure;
use Illuminate\Http\Request;

/** Drops a selected facility from the session if this user may not use it. */
class GuardFacilityContext
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if ($user && $user->deactivated_at && $request->hasSession()) {
            \Illuminate\Support\Facades\Auth::guard('web')->logout();
            $request->session()->invalidate();

            return redirect()->route('login')->withErrors(['email' => 'This account has been deactivated. Please contact your facility.']);
        }
        if ($user && $request->hasSession()) {
            $selected = $request->session()->get('facility_id');
            if ($selected && ! Tenant::mayAccess($user, $selected)) {
                $request->session()->forget(['facility_id', 'facility_name']);
            }
            // Caregivers and family always work in their own facility; owners
            // work in their first home unless they switched to another they own.
            if (in_array($user->role, ['caregiver', 'family'], true) && $user->facility_id) {
                $request->session()->put('facility_id', (int) $user->facility_id);
            } elseif ($user->role === 'admin' && $user->facility_id && ! $request->session()->get('facility_id')) {
                $request->session()->put('facility_id', (int) $user->facility_id);
            }
        }

        return $next($request);
    }
}
