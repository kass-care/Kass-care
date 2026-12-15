<?php

namespace App\Http\Controllers\Facility;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ResidentProfile;
use App\Support\Admission;
use App\Support\PrivateFiles;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Admitting a resident, step by step:
 * 1 Resident, 2 Contacts and wishes, 3 Care needs, 4 Medicines,
 * 5 Documents and agreement, 6 Review. Works for new and existing residents.
 */
class AdmissionController extends Controller
{
    private function facilityId(): int
    {
        $id = Tenant::selectedFacilityId(auth()->user());
        abort_unless($id, 403, 'Please choose a facility first.');

        return $id;
    }

    private function resident(int $facilityId, $id): Client
    {
        return Client::withoutGlobalScopes()->where('facility_id', $facilityId)->findOrFail($id);
    }

    public function index()
    {
        $facilityId = $this->facilityId();
        $rows = Client::withoutGlobalScopes()->current()->where('facility_id', $facilityId)->orderBy('name')->get()
            ->map(function (Client $c) {
                $p = ResidentProfile::for($c);
                $items = Admission::checklist($c, $p);

                return (object) ['client' => $c, 'profile' => $p, 'percent' => Admission::percent($items),
                    'missing' => collect($items)->where('done', false)->pluck('label')->take(3)->all()];
            })->sortBy('percent')->values();

        return view('facility.admissions.index', compact('rows'));
    }

    /** Step 1 for a brand-new resident. */
    public function create()
    {
        $this->facilityId();

        return view('facility.admissions.step', ['step' => 1, 'client' => new Client, 'profile' => new ResidentProfile, 'checklist' => []]);
    }

    public function store(Request $request)
    {
        $facilityId = $this->facilityId();
        $client = new Client;
        $client->facility_id = $facilityId;
        $this->saveStep1($request, $client, $facilityId);

        return redirect()->route('facility.admissions.step', [$client->id, 2])->with('success', "{$client->name} added. Next: contacts and wishes.");
    }

    public function step($id, int $step)
    {
        abort_unless(isset(Admission::STEPS[$step]), 404);
        $facilityId = $this->facilityId();
        $client = $this->resident($facilityId, $id);
        $profile = ResidentProfile::for($client);
        $data = compact('step', 'client', 'profile') + ['checklist' => Admission::checklist($client, $profile)];

        if ($step === 4) {
            $data['meds'] = DB::table('medications')->where('client_id', $client->id)->where('status', 'active')->orderBy('medication_name')->get();
        }
        if ($step === 5) {
            $data['documents'] = DB::table('patient_documents')->where('patient_id', $client->id)->orderByDesc('created_at')->get();
            $data['packets'] = DB::table('admission_packets')->where('client_id', $client->id)->orderByDesc('created_at')->get();
        }

        return view('facility.admissions.step', $data);
    }

    public function save(Request $request, $id, int $step)
    {
        abort_unless(isset(Admission::STEPS[$step]), 404);
        $facilityId = $this->facilityId();
        $client = $this->resident($facilityId, $id);
        $profile = ResidentProfile::for($client);
        $opt = fn (string $list) => ['nullable', Rule::in(array_keys(config("admission.{$list}")))];

        switch ($step) {
            case 1:
                $this->saveStep1($request, $client, $facilityId);
                break;

            case 2:
                $data = $request->validate([
                    'code_status' => $opt('code_status'),
                    'polst_on_file' => ['nullable', 'boolean'],
                    'advance_directive' => ['nullable', 'string', 'max:2000'],
                    'legal_type' => $opt('legal_types'),
                    'legal_name' => ['nullable', 'string', 'max:120'],
                    'legal_phone' => ['nullable', 'string', 'max:40'],
                    'contacts' => ['nullable', 'array', 'max:3'],
                    'contacts.*.name' => ['nullable', 'string', 'max:120'],
                    'contacts.*.relationship' => ['nullable', 'string', 'max:60'],
                    'contacts.*.phone' => ['nullable', 'string', 'max:40'],
                    'contacts.*.email' => ['nullable', 'email', 'max:190'],
                    'medicaid_id' => ['nullable', 'string', 'max:40'],
                    'medicare_id' => ['nullable', 'string', 'max:40'],
                    'insurance_name' => ['nullable', 'string', 'max:120'],
                    'insurance_member_id' => ['nullable', 'string', 'max:60'],
                ]);
                $data['polst_on_file'] = $request->boolean('polst_on_file');
                $data['contacts'] = array_values(array_filter($data['contacts'] ?? [], fn ($c) => trim((string) ($c['name'] ?? '')) !== ''));
                $profile->forceFill($data)->save();
                break;

            case 3:
                $data = $request->validate([
                    'diet' => $opt('diet'), 'texture' => $opt('texture'), 'liquids' => $opt('liquids'),
                    'diet_notes' => ['nullable', 'string', 'max:300'],
                    'mobility' => $opt('mobility'), 'transfer' => $opt('transfer'), 'fall_risk' => $opt('fall_risk'),
                    'cognition' => $opt('cognition'), 'continence' => $opt('continence'),
                    'aids' => ['nullable', 'string', 'max:200'],
                    'elopement_risk' => ['nullable', 'boolean'],
                    'behaviors' => ['nullable', 'string', 'max:2000'],
                    'special_instructions' => ['nullable', 'string', 'max:2000'],
                ]);
                $data['elopement_risk'] = $request->boolean('elopement_risk');
                $profile->forceFill($data)->save();
                break;

            case 4:
                $data = $request->validate([
                    'allergies' => ['nullable', 'string', 'max:1000'],
                    'reconciled' => ['nullable', 'boolean'],
                    'meds_reconcile_note' => ['nullable', 'string', 'max:500'],
                ]);
                $client->forceFill(['allergies' => $data['allergies'] ?? null])->save();
                if ($request->boolean('reconciled')) {
                    $profile->forceFill(['meds_reconciled_at' => now(), 'meds_reconciled_by' => auth()->id(),
                        'meds_reconcile_note' => $data['meds_reconcile_note'] ?? null])->save();
                } else {
                    $profile->forceFill(['meds_reconcile_note' => $data['meds_reconcile_note'] ?? $profile->meds_reconcile_note])->save();
                }
                break;

            case 5:
                $request->validate([
                    'category' => ['required', Rule::in(config('admission.document_categories'))],
                    'document' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,heic,doc,docx', 'max:10240'],
                ]);
                DB::table('patient_documents')->insert([
                    'facility_id' => $facilityId,
                    'patient_id' => $client->id,
                    'uploaded_by' => auth()->id(),
                    'title' => $request->input('category') . ' — ' . $client->name,
                    'category' => $request->input('category'),
                    'file_path' => PrivateFiles::store($request->file('document'), 'patient_documents'),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                if ($request->input('category') === 'POLST') {
                    $profile->forceFill(['polst_on_file' => true])->save();
                }

                return back()->with('success', $request->input('category') . ' uploaded.');

            case 6:
                $profile->forceFill(['admission_completed_at' => now()])->save();
                \App\Services\AuditLogger::log(action: 'admission_completed', description: 'Admission finished',
                    targetType: 'client', targetId: $client->id, clientId: $client->id, clientName: $client->name);

                return redirect()->route('facility.kardex.show', $client->id)->with('success', "Admission saved. This is {$client->name}'s Kardex, which caregivers now see.");
        }

        if (! $profile->exists) {
            $profile->save();
        }
        $next = $request->input('go') === 'stay' ? $step : min(6, $step + 1);

        return redirect()->route('facility.admissions.step', [$client->id, $next])->with('success', 'Saved.');
    }

    private function saveStep1(Request $request, Client $client, int $facilityId): void
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'preferred_name' => ['nullable', 'string', 'max:80'],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'gender' => ['nullable', 'string', 'max:50'],
            'room' => ['nullable', 'string', 'max:100'],
            'language' => ['nullable', 'string', 'max:60'],
            'photo' => ['nullable', 'image', 'max:4096'],
            'admitted_at' => ['required', 'date'],
            'admitted_from' => ['nullable', Rule::in(array_keys(config('admission.admitted_from')))],
            'admitted_from_note' => ['nullable', 'string', 'max:200'],
            'primary_care_provider' => ['nullable', 'string', 'max:255'],
            'psychiatrist' => ['nullable', 'string', 'max:255'],
            'cardiologist' => ['nullable', 'string', 'max:255'],
            'pharmacy' => ['nullable', 'string', 'max:255'],
            'diagnosis' => ['nullable', 'string', 'max:1000'],
        ]);
        $client->forceFill([
            'name' => $data['name'], 'date_of_birth' => $data['date_of_birth'], 'gender' => $data['gender'] ?? null,
            'room' => $data['room'] ?? null, 'primary_care_provider' => $data['primary_care_provider'] ?? null,
            'psychiatrist' => $data['psychiatrist'] ?? null, 'cardiologist' => $data['cardiologist'] ?? null,
            'pharmacy' => $data['pharmacy'] ?? null, 'diagnosis' => $data['diagnosis'] ?? null, 'facility_id' => $facilityId,
        ]);
        if ($request->hasFile('photo')) {
            $client->photo = PrivateFiles::store($request->file('photo'), 'clients');
        }
        $client->save();

        $profile = ResidentProfile::for($client);
        $profile->forceFill([
            'facility_id' => $facilityId,
            'preferred_name' => $data['preferred_name'] ?? null,
            'language' => $data['language'] ?? null,
            'admitted_at' => $data['admitted_at'],
            'admitted_from' => $data['admitted_from'] ?? null,
            'admitted_from_note' => $data['admitted_from_note'] ?? null,
        ])->save();
    }
}
