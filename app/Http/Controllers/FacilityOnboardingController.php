<?php

namespace App\Http\Controllers;

use App\Models\Facility;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class FacilityOnboardingController extends Controller
{
    public function create()
    {
        $plans = [
            'facility' => [
                'name' => 'Facility',
                'facility_limit' => 1,
            ],
        ];

        return view('auth.register-facility', compact('plans'));
    }

    public function store(Request $request)
    {
        $plans = [
            'facility' => [
                'facility_limit' => 1,
            ],
        ];

        if ($reason = \App\Support\SpamGuard::check($request, ['facility_name', 'admin_name', 'facility_email'])) {
            return \App\Support\SpamGuard::reject($request, $reason);
        }

        $request->validate([
            'facility_name' => ['required', 'string', 'max:255'],
            'facility_email' => ['nullable', 'email', 'max:255'],
            'admin_name' => ['required', 'string', 'max:255'],
            'admin_email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'plan' => ['required', 'string', 'in:facility'],
            'accept_terms' => ['accepted'],
            'kind' => ['nullable', 'in:facility,agency'],
        ]);

        $selectedPlan = 'facility';
        $facilityLimit = $plans[$selectedPlan]['facility_limit'];

        DB::beginTransaction();

        try {
            $facility = Facility::create([
                'name' => $request->facility_name,
                'email' => $request->facility_email,
                'accepted_terms' => true,
                'accepted_terms_at' => now(),
                'contact_person' => $request->admin_name,
                'subscription_status' => 'trialing',
                'subscription_starts_at' => now(),
                'subscription_ends_at' => now()->addDays(30),
                'trial_ends_at' => now()->addDays(30),
                'facility_limit' => $facilityLimit,
                'plan' => $selectedPlan,
            ]);
            $facility->forceFill(['kind' => $request->input('kind', 'facility') === 'agency' ? 'agency' : 'facility'])->save();

            $user = User::create([
                'name' => $request->admin_name,
                'email' => strtolower($request->admin_email),
                'password' => Hash::make($request->password),
                'role' => 'admin',
                'facility_id' => $facility->id,
                'plan' => $selectedPlan,
                'subscription_status' => 'trialing',
                'subscription_starts_at' => now(),
                'subscription_ends_at' => now()->addDays(30),
                'trial_ends_at' => now()->addDays(30),
                'facility_limit' => $facilityLimit,
            ]);

            DB::commit();

            Auth::login($user);
            session(['facility_id' => $facility->id]);

            try {
                $user->notify(new \App\Notifications\WelcomeOwner());
            } catch (\Throwable $e) {
                report($e);
            }

            return redirect()
                ->route('facility.admin.home')
                ->with('success', 'Welcome to KassCare! Your 30-day free trial has started. No card needed until it ends.');
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);

            return back()->withInput()->withErrors([
                'error' => 'Facility registration failed. Please try again or contact KassCare support.',
            ]);
        }
    }
}
