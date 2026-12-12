<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BillingController extends Controller
{
    /**
     * Central plan catalog for Kass Care SaaS
     */
    protected function plans(): array
    {
        // All plans live in config/plans.php (one source of truth).
        return config('plans');
    }

    /**
     * Show billing page
     */
    public function index()
    {
        $user = Auth::user();
        $plans = $this->plans();

        return view('billing.index', [
            'user' => $user,
            'plans' => $plans,
            'currentPlan' => $user->plan ?? 'none',
            'subscriptionStatus' => $user->subscription_status ?? 'inactive',
        ]);
    }

    /**
     * Start Stripe checkout
     */
    public function subscribe(Request $request)
    {
        $user = Auth::user();
        $plans = $this->plans();

        $request->validate([
            'plan' => 'required|string|in:facility,facility_unlimited,provider_solo,provider_pro',
        ]);

        $selectedPlan = $request->plan;
        $selectedPlanConfig = $plans[$selectedPlan];

        $priceId = $selectedPlanConfig['price_id'];
if (empty($priceId) || str_contains($priceId, 'PUT_')) {
    return back()->with('error', 'Stripe price is not configured for this plan yet.');
}        
$facilityLimit = $selectedPlanConfig['facility_limit'] ?? 9999; // 9999 = unlimited

        $user->update([
            'plan' => $selectedPlan,
            'facility_limit' => $facilityLimit,
            'subscription_status' => 'pending',
        ]);

        if (! $user->stripe_id) {
            $user->createAsStripeCustomer();
        }

        return $user->newSubscription('default', $priceId)->checkout([
            'success_url' => route('billing.success') . '?plan=' . $selectedPlan,
            'cancel_url' => route('billing.index'),
        ]);
    }

    /**
     * After successful payment
     */
    public function success(Request $request)
    {
        $user = Auth::user();

        $plans = $this->plans();
        $plan = $request->get('plan', $user->plan ?? 'facility');

        if (! array_key_exists($plan, $plans)) {
            $plan = 'facility';
        }

        $facilityLimit = $plans[$plan]['facility_limit'] ?? 9999; // 9999 = unlimited

        $user->update([
            'plan' => $plan,
            'subscription_status' => 'active',
            'subscription_starts_at' => now(),
            'subscription_ends_at' => now()->addMonth(),
            'facility_limit' => $facilityLimit,
        ]);

        if ($user->role === 'admin') {
            \App\Models\Facility::whereIn('id', array_filter(array_merge([$user->facility_id], $user->ownedFacilityIds())))
                ->update(['subscription_status' => 'active', 'plan' => $plan, 'facility_limit' => $facilityLimit]);
            if (! session()->has('facility_id') && ! empty($user->facility_id)) {
                session(['facility_id' => $user->facility_id]);
            }

            return redirect()
                ->route('facility.admin.home')
                ->with('success', '🎉 Subscription successful! Your facility is now active.');
        }

        if ($user->role === 'provider') {
            return redirect()
                ->route('provider.dashboard')
                ->with('success', '🎉 Subscription successful! Your plan is now active.');
        }

        if ($user->role === 'caregiver') {
            return redirect()
                ->route('caregiver.dashboard')
                ->with('success', '🎉 Subscription successful! Your plan is now active.');
        }

        return redirect()
            ->route('facility.admin.home')
            ->with('success', '🎉 Subscription successful! Your plan is now active.');
    }

    /**
     * Billing notice page for inactive subscriptions
     */
    public function notice()
    {
        $user = Auth::user();

        return view('billing.notice', compact('user'));
    }
}
