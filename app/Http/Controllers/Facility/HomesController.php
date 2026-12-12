<?php

namespace App\Http\Controllers\Facility;

use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Owners with more than one home: see them, switch between them, add one. */
class HomesController extends Controller
{
    public function index(Request $request)
    {
        $owner = $request->user();
        abort_unless($owner->role === 'admin', 403);
        $homes = Facility::whereIn('id', $owner->allOwnedFacilityIds())->orderBy('name')->get();
        $limit = $owner->homeLimit();
        $current = Tenant::selectedFacilityId($owner);
        $plans = config('plans');

        return view('facility.homes.index', compact('homes', 'limit', 'current', 'plans', 'owner'));
    }

    public function store(Request $request)
    {
        $owner = $request->user();
        abort_unless($owner->role === 'admin' && $owner->facility_id, 403);
        $limit = $owner->homeLimit();
        $count = count($owner->allOwnedFacilityIds());
        if ($limit !== null && $count >= $limit) {
            return back()->with('error', "Your plan covers {$limit} homes. Upgrade to Facility Unlimited in Billing to add more.");
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
        ]);
        $first = Facility::findOrFail($owner->facility_id); // the home they are working in

        $home = DB::transaction(function () use ($data, $first, $owner) {
            $home = Facility::forceCreate([
                'name' => $data['name'],
                'address' => $data['address'] ?? null,
                'phone' => $data['phone'] ?? null,
                'contact_person' => $owner->name,
                'email' => $first->email,
                'organization_id' => $first->organization_id,
                'kind' => $first->kind ?? 'facility',
                // A second home rides on the owner's plan and trial.
                'subscription_status' => $first->subscription_status,
                'trial_ends_at' => $first->trial_ends_at,
                'subscription_starts_at' => $first->subscription_starts_at,
                'subscription_ends_at' => $first->subscription_ends_at,
                'plan' => $first->plan,
                'facility_limit' => $first->facility_limit ?? 1,
                'accepted_terms' => true,
                'accepted_terms_at' => now(),
                'visit_frequency_days' => $first->visit_frequency_days ?? 60,
                'allowed_radius_meters' => $first->allowed_radius_meters ?? 150,
            ]);
            foreach ([$first->id, $home->id] as $id) {
                DB::table('facility_owners')->insertOrIgnore(['user_id' => $owner->id, 'facility_id' => $id, 'created_at' => now(), 'updated_at' => now()]);
            }

            return $home;
        });

        \App\Support\Tenant::switchOwnerHome($owner->fresh(), (int) $home->id);

        return redirect()->route('facility.homes.index')->with('success', "{$home->name} was added, and you are now working in it. Switch homes here any time.");
    }
}
