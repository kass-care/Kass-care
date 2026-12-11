<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Diagnosis;
use App\Models\Medication;
use Illuminate\Http\Request;

class MedicationController extends Controller
{
    public function create(Client $client)
    {
        $user = auth()->user();
        abort_if(!$user, 403, 'Unauthorized.');

        $facilityId = session('facility_id') ?? ($user->facility_id ?? null);

        if ($facilityId) {
            abort_if((int) $client->facility_id !== (int) $facilityId, 403, 'Unauthorized.');
        }

        $diagnoses = Diagnosis::where('client_id', $client->id)
            ->latest()
            ->get();

        return view('medications.create', compact('client', 'diagnoses'));
    }

    public function store(Request $request, Client $client)
    {
        $user = auth()->user();
        abort_if(!$user, 403, 'Unauthorized.');

        $facilityId = session('facility_id') ?? ($user->facility_id ?? null);

        if ($facilityId) {
            abort_if((int) $client->facility_id !== (int) $facilityId, 403, 'Unauthorized.');
        }

        $validated = $request->validate([
            'medication_name' => ['required', 'string', 'max:255'],
            'diagnosis_id' => ['nullable', 'exists:diagnoses,id'],
            'dose' => ['nullable', 'string', 'max:255'],
            'frequency' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'string', 'max:50'],
            'instructions' => ['nullable', 'string'],
            'route' => ['nullable', 'string', 'max:255'],
            'is_prn' => ['nullable', 'boolean'],
            'emar_times' => ['nullable', 'array'],
            'emar_times.*' => ['string', 'in:Morning,Noon,Evening,Bedtime,PRN'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        if (!empty($validated['diagnosis_id'])) {
            $diagnosisBelongsToClient = Diagnosis::where('id', $validated['diagnosis_id'])
                ->where('client_id', $client->id)
                ->exists();

            abort_if(!$diagnosisBelongsToClient, 403, 'Diagnosis does not belong to this patient.');
        }

        // Providers' own orders are approved at once. When the facility works
        // with a KassCare provider, owner-entered medications wait for that
        // provider's approval. Facilities without a KassCare provider enter
        // medications straight from the prescription, so caregivers can give them.
        $facilityHasProvider = $client->facility_id && (
            \Illuminate\Support\Facades\DB::table('facility_provider')->where('facility_id', $client->facility_id)->exists()
            || \App\Models\Facility::whereKey($client->facility_id)->whereNotNull('provider_id')->exists()
        );

        $approvalStatus = match (true) {
            in_array($user->role, ['provider', 'super_admin'], true) => 'approved',
            $facilityHasProvider => 'pending',
            default => 'approved',
        };

        $status = $approvalStatus === 'approved'
            ? ($validated['status'] ?? 'active')
            : 'pending';

        Medication::create([
            'client_id' => $client->id,
            'diagnosis_id' => $validated['diagnosis_id'] ?? null,
            'medication_name' => $validated['medication_name'],
            'dose' => $validated['dose'] ?? null,
            'frequency' => $validated['frequency'] ?? null,
            'status' => $status,
            'approval_status' => $approvalStatus,
            'approved_by' => $approvalStatus === 'approved' ? $user->id : null,
            'approved_at' => $approvalStatus === 'approved' ? now() : null,
            'provider_note' => null,
            'instructions' => $validated['instructions'] ?? null,
            'prescribed_by' => $user->id,
            'route' => $validated['route'] ?? null,
            'is_prn' => $request->boolean('is_prn'),
            'emar_times' => $validated['emar_times'] ?? ['Morning'],
            'start_date' => $validated['start_date'] ?? null,
            'end_date' => $validated['end_date'] ?? null,
        ]);

        if ($user->role === 'provider') {
            return redirect()
                ->route('provider.patients.workspace', $client->id)
                ->with('success', 'Medication added successfully.');
        }

        return redirect()
            ->back()
            ->with('success', $approvalStatus === 'pending'
                ? 'Medication submitted for provider approval. It appears on the eMAR once approved.'
                : 'Medication added. It now appears on the eMAR.');
    }
}
