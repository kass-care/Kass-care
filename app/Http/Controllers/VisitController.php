<?php

namespace App\Http\Controllers;

use App\Models\Caregiver;
use App\Models\Client;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VisitController extends Controller
{
public function index()
{
    $user = auth()->user();

    $query = Visit::with(['client', 'caregiver', 'provider', 'facility'])
        ->latest();

    if ($user->role === 'super_admin') {
        if (session('facility_id')) {
            $query->where('facility_id', session('facility_id'));
        }
    } else {
        $facilityIds = DB::table('facility_provider')
            ->where('provider_id', $user->id)
            ->pluck('facility_id');

        $query->whereIn('facility_id', $facilityIds);
    }

    $visits = $query->get();

    return view('visits.index', compact('visits'));
}
    public function create()
    {
        $user = auth()->user();

        $facilityIds = DB::table('facility_provider')
            ->where('provider_id', $user->id)
            ->pluck('facility_id');

        $clients = Client::whereIn('facility_id', $facilityIds)
            ->orderBy('name')
            ->get();

        $caregivers = Caregiver::whereIn('facility_id', $facilityIds)
            ->orderBy('name')
            ->get();

        return view('visits.create', compact('clients', 'caregivers'));
    }

    public function store(Request $request)
    {
        $user = auth()->user();

        $facilityIds = DB::table('facility_provider')
            ->where('provider_id', $user->id)
            ->pluck('facility_id');

        $validated = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'caregiver_id' => ['required', 'exists:caregivers,id'],
            'activity' => ['required', 'string', 'max:255'],
            'visit_date' => ['required', 'date'],
            'status' => ['required', 'string', 'max:50'],
        ]);

        $client = Client::findOrFail($validated['client_id']);
        $caregiver = Caregiver::findOrFail($validated['caregiver_id']);

        // SECURITY CHECK
        abort_if(
            !$facilityIds->contains($client->facility_id),
            403,
            'Client not in your facilities.'
        );

        abort_if(
            !$facilityIds->contains($caregiver->facility_id),
            403,
            'Caregiver not in your facilities.'
        );

        Visit::create([
            'client_id' => $client->id,
            'caregiver_id' => $caregiver->id,
            'activity' => $validated['activity'],
            'visit_date' => $validated['visit_date'],
            'status' => $validated['status'],
            'facility_id' => $client->facility_id,
        ]);

        return redirect()
            ->route('admin.visits.index')
            ->with('success', 'Visit created successfully!');
    }

    public function edit(Visit $visit)
    {
        $this->authorizeVisit($visit);

        $user = auth()->user();

        // The people at this visit's facility (super admins manage every facility).
        $facilityIds = $user->role === 'super_admin'
            ? collect([$visit->facility_id])
            : DB::table('facility_provider')->where('provider_id', $user->id)->pluck('facility_id');

        $clients = Client::withoutGlobalScopes()->whereIn('facility_id', $facilityIds)->orderBy('name')->get();
        $caregivers = Caregiver::withoutGlobalScopes()->whereIn('facility_id', $facilityIds)->orderBy('name')->get();

        return view('facility.visits.edit', compact('visit', 'clients', 'caregivers'));
    }

    public function update(Request $request, Visit $visit)
    {
        $this->authorizeVisit($visit);

        $validated = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'caregiver_id' => ['required', 'exists:caregivers,id'],
            'activity' => ['required', 'string', 'max:255'],
            'visit_date' => ['required', 'date'],
            'status' => ['required', 'string', 'max:50'],
        ]);

        $client = Client::findOrFail($validated['client_id']);
        $caregiver = Caregiver::findOrFail($validated['caregiver_id']);

        abort_if(
            $client->facility_id != $visit->facility_id,
            403,
            'Client mismatch.'
        );

        abort_if(
            $caregiver->facility_id != $visit->facility_id,
            403,
            'Caregiver mismatch.'
        );

        $visit->update([
            'client_id' => $client->id,
            'caregiver_id' => $caregiver->id,
            'activity' => $validated['activity'],
            'visit_date' => $validated['visit_date'],
            'status' => $validated['status'],
        ]);

        return redirect()
            ->route('admin.visits.index')
            ->with('success', 'Visit updated successfully!');
    }

    public function destroy(Visit $visit)
    {
        $this->authorizeVisit($visit);

        if ($visit->check_in_time || ($kept = \App\Support\RecordGuard::visitBlocker($visit->id))) {
            return back()->with('error', 'This visit has care records, so it cannot be deleted. Change its status to cancelled instead.');
        }

        $visit->delete();

        return redirect()
            ->route('admin.visits.index')
            ->with('success', 'Visit deleted successfully!');
    }

    private function authorizeVisit(Visit $visit): void
    {
        $user = auth()->user();

        if ($user->role === 'super_admin') {
            return;
        }

        $facilityIds = DB::table('facility_provider')
            ->where('provider_id', $user->id)
            ->pluck('facility_id');

        abort_if(
            !$facilityIds->contains($visit->facility_id),
            403,
            'Unauthorized visit access.'
        );
    }
public function show(\App\Models\Visit $visit)
{
    $user = auth()->user();

    if ($user && $user->role !== 'super_admin') {
        $facilityId = session('facility_id') ?? $user->facility_id ?? null;

        abort_if(
            $facilityId && (int) $visit->facility_id !== (int) $facilityId,
            403,
            'Unauthorized visit access.'
        );
    }

    return redirect()->route('admin.visits.index');
}
}
