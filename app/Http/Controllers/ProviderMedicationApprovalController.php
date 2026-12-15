<?php

namespace App\Http\Controllers;

use App\Models\Medication;
use Illuminate\Http\Request;

class ProviderMedicationApprovalController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        abort_if(!$user, 403, 'Unauthorized.');

        $selected = \App\Support\Tenant::selectedFacilityId($user);
        $facilityIds = $selected ? [$selected] : (\App\Support\Tenant::allowedFacilityIds($user) ?? \App\Models\Facility::pluck('id')->all());

        $medications = Medication::with(['client', 'provider'])
            ->whereIn('client_id', \App\Models\Client::withoutGlobalScopes()->whereIn('facility_id', $facilityIds ?: [0])->select('id'))
            ->where('approval_status', 'pending')
            ->latest()
            ->get();

        return view('provider.medication-approvals.index', compact('medications'));
    }

    public function approve(Request $request, Medication $medication)
    {
        $user = auth()->user();

        abort_if(!$user, 403, 'Unauthorized.');

        $facilityId = \App\Models\Client::withoutGlobalScopes()->whereKey($medication->client_id)->value('facility_id');
        abort_unless(\App\Support\Tenant::mayAccess($user, $facilityId), 404);

        $medication->update([
            'approval_status' => 'approved',
            'approved_by' => $user->id,
            'approved_at' => now(),
            'provider_note' => $request->input('provider_note'),
            'status' => 'active',
        ]);

        return back()->with('success', 'Medication approved successfully.');
    }

    public function reject(Request $request, Medication $medication)
    {
        $user = auth()->user();

        abort_if(!$user, 403, 'Unauthorized.');

        $facilityId = \App\Models\Client::withoutGlobalScopes()->whereKey($medication->client_id)->value('facility_id');
        abort_unless(\App\Support\Tenant::mayAccess($user, $facilityId), 404);

        $request->validate([
            'provider_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $medication->update([
            'approval_status' => 'rejected',
            'approved_by' => $user->id,
            'approved_at' => now(),
            'provider_note' => $request->input('provider_note'),
            'status' => 'paused',
        ]);

        return back()->with('success', 'Medication rejected.');
    }
}
