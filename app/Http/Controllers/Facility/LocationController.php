<?php

namespace App\Http\Controllers\Facility;

use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Support\Tenant;
use Illuminate\Http\Request;

/** Where the home is, so KassCare can check caregiver check-ins (visit verification). */
class LocationController extends Controller
{
    private function facility(): Facility
    {
        $id = Tenant::selectedFacilityId(auth()->user());
        abort_unless($id, 403, 'Please choose a facility first.');

        return Facility::findOrFail($id);
    }

    public function edit()
    {
        $facility = $this->facility();
        $recent = \App\Models\Visit::withoutGlobalScopes()->where('facility_id', $facility->id)
            ->whereIn('check_in_location_status', ['far', 'no_gps'])
            ->orWhere(fn ($q) => $q->where('facility_id', $facility->id)->whereIn('check_out_location_status', ['far', 'no_gps']))
            ->with('client')->latest('updated_at')->limit(20)->get();

        return view('facility.location.edit', compact('facility', 'recent'));
    }

    public function update(Request $request)
    {
        $facility = $this->facility();
        $data = $request->validate([
            'address' => ['nullable', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'radius_feet' => ['required', 'integer', 'min:100', 'max:3000'],
        ], [
            'latitude.required' => 'Tap "Use my current location" while you are at the home, or type the numbers.',
            'longitude.required' => 'Tap "Use my current location" while you are at the home, or type the numbers.',
        ]);

        $facility->forceFill([
            'address' => $data['address'] ?? $facility->address,
            'latitude' => round((float) $data['latitude'], 7),
            'longitude' => round((float) $data['longitude'], 7),
            'allowed_radius_meters' => (int) round($data['radius_feet'] / 3.28084),
        ])->save();

        return back()->with('success', 'Home location saved. Caregiver check-ins are now checked against it.');
    }
}
