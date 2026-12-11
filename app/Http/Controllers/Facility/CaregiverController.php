<?php

namespace App\Http\Controllers\Facility;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class CaregiverController extends Controller
{
    public function index()
    {
        $facilityId = session('facility_id') ?? auth()->user()->facility_id;

        $caregivers = User::where('role', 'caregiver')
            ->where('facility_id', $facilityId)
            ->orderByRaw('deactivated_at is not null')
            ->orderBy('name')
            ->get();

        return view('facility.caregivers.index', compact('caregivers'));
    }

    public function create()
    {
        return view('facility.caregivers.create');
    }

    /** Add a caregiver: email an invite (recommended) or set a password now. */
    public function store(Request $request)
    {
        return app(\App\Http\Controllers\FacilityCaregiverController::class)->store($request);
    }

    public function edit($id)
    {
        $facilityId = session('facility_id') ?? auth()->user()->facility_id;

        $caregiver = User::where('role', 'caregiver')
            ->where('facility_id', $facilityId)
            ->findOrFail($id);

        return view('facility.caregivers.edit', compact('caregiver'));
    }

    public function update(Request $request, $id)
    {
        $facilityId = session('facility_id') ?? auth()->user()->facility_id;

        $caregiver = User::where('role', 'caregiver')
            ->where('facility_id', $facilityId)
            ->findOrFail($id);

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,' . $caregiver->id],
            'password' => ['nullable', 'string', 'min:8'],
            'providerone_id' => ['nullable', 'string', 'max:40'],
        ]);
        $caregiver->providerone_id = $request->input('providerone_id') ?: null;

        $caregiver->name = $request->name;
        $caregiver->email = $request->email;

        if ($request->filled('password')) {
            $caregiver->password = Hash::make($request->password);
        }

        $caregiver->save();

        return redirect()
            ->route('facility.caregivers.index')
            ->with('success', 'Caregiver updated successfully.');
    }

    /**
     * "Remove" a caregiver: deactivate, never delete. Their visits, care logs
     * and medication records must stay for inspections and audits.
     */
    public function destroy($id)
    {
        $facilityId = session('facility_id') ?? auth()->user()->facility_id;

        $caregiver = User::where('role', 'caregiver')
            ->where('facility_id', $facilityId)
            ->findOrFail($id);

        $caregiver->forceFill(['deactivated_at' => now(), 'remember_token' => null])->save();
        \App\Models\Caregiver::where('user_id', $caregiver->id)->update(['status' => 'Inactive']);

        return redirect()
            ->route('facility.caregivers.index')
            ->with('success', "{$caregiver->name} was deactivated and can no longer sign in. Their records are kept.");
    }

    public function reactivate($id)
    {
        $facilityId = session('facility_id') ?? auth()->user()->facility_id;

        $caregiver = User::where('role', 'caregiver')
            ->where('facility_id', $facilityId)
            ->findOrFail($id);

        $caregiver->forceFill(['deactivated_at' => null])->save();
        \App\Models\Caregiver::where('user_id', $caregiver->id)->update(['status' => 'Active']);

        return back()->with('success', "{$caregiver->name} is active again.");
    }
}
