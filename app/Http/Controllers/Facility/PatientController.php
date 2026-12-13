<?php

namespace App\Http\Controllers\Facility;

use App\Http\Controllers\Controller;
use App\Models\Client;
use Illuminate\Http\Request;

class PatientController extends Controller
{
    private function facilityId()
    {
        $user = auth()->user();

        if ($user && $user->role === 'admin') {
            return $user->facility_id;
        }

        return session('facility_id') ?? $user?->facility_id;
    }

    public function index()
    {
        $facilityId = $this->facilityId();

        $patients = Client::withoutGlobalScopes()
            ->where('facility_id', $facilityId)
            ->orderByDesc('id')
            ->get();

        return view('facility.patients.index', compact('patients'));
    }

    public function create()
    {
        return view('facility.patients.create');
    }

    public function store(Request $request)
    {
        $facilityId = $this->facilityId();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', 'string', 'max:50'],
            'room_number' => ['nullable', 'string', 'max:100'],
            'photo' => ['nullable', 'image', 'max:2048'],
            'allergies' => ['nullable', 'string'],
            'psychiatrist' => ['nullable', 'string', 'max:255'],
            'cardiologist' => ['nullable', 'string', 'max:255'],
            'primary_care_provider' => ['nullable', 'string', 'max:255'],
            'pharmacy' => ['nullable', 'string', 'max:255'],
        ]);

        if ($request->hasFile('photo')) {
            $data['photo'] = \App\Support\PrivateFiles::store($request->file('photo'), 'clients');
        }

        Client::create([
            'name' => $data['name'],
            'date_of_birth' => $data['date_of_birth'] ?? null,
            'gender' => $data['gender'] ?? null,
            'room' => $data['room_number'] ?? null,
            'facility_id' => $facilityId,
            'photo' => $data['photo'] ?? null,
            'allergies' => $data['allergies'] ?? null,
            'psychiatrist' => $data['psychiatrist'] ?? null,
            'cardiologist' => $data['cardiologist'] ?? null,
            'primary_care_provider' => $data['primary_care_provider'] ?? null,
            'pharmacy' => $data['pharmacy'] ?? null,
        ]);

        return redirect()
            ->route('facility.patients.index')
            ->with('success', 'Patient created successfully.');
    }

    public function show($id)
    {
        $facilityId = $this->facilityId();

        $patient = Client::withoutGlobalScopes()
            ->where('facility_id', $facilityId)
            ->findOrFail($id);

        return view('facility.patients.show', compact('patient'));
    }

    /** Resident moved out, went to hospital long-term, or passed away. Records are kept. */
    public function discharge(Request $request, $id)
    {
        $facilityId = $this->facilityId();
        $patient = Client::withoutGlobalScopes()->where('facility_id', $facilityId)->findOrFail($id);
        $data = $request->validate([
            'status' => ['required', 'in:discharged,deceased'],
            'discharged_at' => ['required', 'date', 'before_or_equal:today'],
            'discharge_reason' => ['nullable', 'string', 'max:300'],
        ]);
        $patient->forceFill($data)->save();

        // Upcoming visits for this resident are no longer needed.
        \App\Models\Visit::withoutGlobalScopes()->where('client_id', $patient->id)
            ->whereDate('visit_date', '>', $data['discharged_at'])->whereNull('check_in_time')
            ->update(['status' => 'cancelled']);

        \App\Services\AuditLogger::log(action: 'patient_discharged', description: ucfirst($data['status']) . ' on ' . $data['discharged_at'],
            targetType: 'client', targetId: $patient->id, clientId: $patient->id, clientName: $patient->name, meta: ['facility_id' => $facilityId]);

        return redirect()->route('facility.patients.show', $patient->id)
            ->with('success', "{$patient->name} is marked {$data['status']}. Their records are kept and still appear in reports and the inspection binder.");
    }

    public function readmit($id)
    {
        $facilityId = $this->facilityId();
        $patient = Client::withoutGlobalScopes()->where('facility_id', $facilityId)->findOrFail($id);
        $patient->forceFill(['status' => null, 'discharged_at' => null, 'discharge_reason' => null])->save();

        return redirect()->route('facility.patients.show', $patient->id)->with('success', "{$patient->name} is back on the daily screens.");
    }

    public function edit($id)
    {
        $facilityId = $this->facilityId();

        $patient = Client::withoutGlobalScopes()
            ->where('facility_id', $facilityId)
            ->findOrFail($id);

        return view('facility.patients.edit', compact('patient'));
    }

    public function update(Request $request, $id)
    {
        $facilityId = $this->facilityId();

        $patient = Client::withoutGlobalScopes()
            ->where('facility_id', $facilityId)
            ->findOrFail($id);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', 'string', 'max:50'],
            'room_number' => ['nullable', 'string', 'max:100'],
            'photo' => ['nullable', 'image', 'max:2048'],
            'allergies' => ['nullable', 'string'],
            'psychiatrist' => ['nullable', 'string', 'max:255'],
            'cardiologist' => ['nullable', 'string', 'max:255'],
            'primary_care_provider' => ['nullable', 'string', 'max:255'],
            'pharmacy' => ['nullable', 'string', 'max:255'],
        ]);

        if ($request->hasFile('photo')) {
            $data['photo'] = \App\Support\PrivateFiles::store($request->file('photo'), 'clients');
        }

        $patient->update([
            'name' => $data['name'],
            'date_of_birth' => $data['date_of_birth'] ?? null,
            'gender' => $data['gender'] ?? null,
            'room' => $data['room_number'] ?? null,
            'photo' => $data['photo'] ?? $patient->photo,
            'allergies' => $data['allergies'] ?? null,
            'psychiatrist' => $data['psychiatrist'] ?? null,
            'cardiologist' => $data['cardiologist'] ?? null,
            'primary_care_provider' => $data['primary_care_provider'] ?? null,
            'pharmacy' => $data['pharmacy'] ?? null,
        ]);

        return redirect()
            ->route('facility.patients.index')
            ->with('success', 'Patient updated successfully.');
    }
}
