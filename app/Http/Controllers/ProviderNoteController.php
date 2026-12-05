<?php

namespace App\Http\Controllers;

use App\Models\Alert;
use App\Models\ProviderNote;
use App\Models\Visit;
use Illuminate\Http\Request;
use App\Services\ClinicalCodingService;

class ProviderNoteController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        abort_if(!$user, 403, 'Unauthorized.');

        $facilityId = session('facility_id') ?? ($user->facility_id ?? null);

        $notes = ProviderNote::with(['visit.client', 'visit.caregiver'])
            ->visibleTo($user)
            ->when($facilityId, function ($query) use ($facilityId) {
                $query->whereHas('visit', function ($visitQuery) use ($facilityId) {
                    $visitQuery->where('facility_id', $facilityId);
                });
            })
            ->latest()
            ->get();

        return view('provider.notes.index', compact('notes'));
    }

    public function create(Request $request)
    {
        $user = auth()->user();
        abort_if(!$user, 403, 'Unauthorized.');

        $visitId = $request->get('visit_id');

        if (!$visitId) {
            return redirect()
                ->route('provider.calendar')
                ->with('error', 'No visit was selected for note creation.');
        }

        $facilityId = session('facility_id') ?? ($user->facility_id ?? null);

        $visit = Visit::with(['client', 'caregiver', 'careLogs'])
            ->when($facilityId, fn ($query) => $query->where('facility_id', $facilityId))
            ->findOrFail($visitId);

        $client = $visit->client;
       
        $clientName = $client?->name ?? 'Unknown Client';
        $clientDob = $client?->date_of_birth ?? null;

        $subjective = '';
        $objective = '';
        $assessment = 'Patient evaluated based on caregiver observations, clinical measurements, and provider assessment.';
        $plan = 'Continue monitoring. Adjust care plan as clinically indicated.';
        // 🔥 Pull previous note for this client
$previousNote = \App\Models\ProviderNote::where('client_id', $visit->client_id)
    ->where('visit_id', '!=', $visitId)
    ->whereHas('visit', function ($q) use ($visit) {
        $q->where('facility_id', $visit->facility_id);
    })
    ->latest()
    ->first();
if ($previousNote) {
    $subjective = $previousNote->subjective ?? $subjective;
    $objective = $previousNote->objective ?? $objective;
    $assessment = $previousNote->assessment ?? $assessment;
    $plan = $previousNote->plan ?? $plan;
}
        $latestLog = $visit->careLogs->sortByDesc('created_at')->first();

if (!$previousNote && $latestLog && !empty($latestLog->notes)) {
    $subjective = 'Caregiver reported: ' . $latestLog->notes;
}
        return view('provider.notes.create', compact(
            'visit',
            'clientName',
            'clientDob',
            'subjective',
            'objective',
            'assessment',
            'plan'
        ));
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        abort_if(!$user, 403, 'Unauthorized.');

          $validated = $request->validate([
    // validation rules...

            'visit_id' => ['required', 'exists:visits,id'],
            'chief_complaint' => ['nullable', 'string'],
            'subjective' => ['nullable', 'string'],
            'objective' => ['nullable', 'string'],
$screeningNotes = $request->input('screening_notes'),            
'assessment' => ['nullable', 'string'],
            'plan' => ['nullable', 'string'],

            'weight' => ['nullable', 'numeric'],
            'height' => ['nullable', 'numeric'],
            'bmi' => ['nullable', 'numeric'],

            'screening_items' => ['nullable', 'array'],
            'screening_items.*' => ['nullable', 'string'],
            'screening_other' => ['nullable', 'string'],
        ]);

        $facilityId = session('facility_id') ?? ($user->facility_id ?? null);

        $visit = Visit::with(['client', 'caregiver'])
            ->when($facilityId, fn ($query) => $query->where('facility_id', $facilityId))
            ->findOrFail($validated['visit_id']);

        $client = $visit->client;

        if ($client && (!empty($validated['weight']) || !empty($validated['height']))) {
            $client->update([
                'weight' => $validated['weight'] ?? $client->weight,
                'height' => $validated['height'] ?? $client->height,
            ]);
        }

        $clientName = $client?->name ?? 'Unknown Client';
        $clientDob = $client?->date_of_birth ?? null;
    $screeningItems = $validated['screening_items'] ?? [];
$screeningOther = $validated['screening_other'] ?? null;
$objective = trim($validated['objective'] ?? '');

// Build clean screening notes
$screeningNotes = '';

if (!empty($screeningItems) || !empty($screeningOther)) {
    $screeningNotes .= "Adult Screening & Immunization Review:\n";

    foreach ($screeningItems as $item) {
        $screeningNotes .= "- " . $item . "\n";
    }

    if (!empty($screeningOther)) {
        $screeningNotes .= "- Other: " . $screeningOther . "\n";
    }
}

        $combinedNote = trim(
            "Client: " . $clientName . "\n" .
            "DOB: " . ($clientDob ?: 'N/A') . "\n\n" .
            "Chief Complaint: " . ($validated['chief_complaint'] ?? '') . "\n\n" .
            "S: " . ($validated['subjective'] ?? '') . "\n\n" .
            "O: " . $objective . "\n\n" .
            "A: " . ($validated['assessment'] ?? '') . "\n\n" .
            "P: " . ($validated['plan'] ?? '')
        );

        $providerNote = ProviderNote::updateOrCreate(
            ['visit_id' => $visit->id],
            [
                'client_id' => $visit->client_id,
                'visit_id' => $visit->id,
                'provider_id' => $user->id,
                'chief_complaint' => $validated['chief_complaint'] ?? null,
                'subjective' => $validated['subjective'] ?? null,
                'objective' => $objective,
               'screening_notes' => $screeningNotes,
                'assessment' => $validated['assessment'] ?? null,
                'plan' => $validated['plan'] ?? null,
                'note' => $combinedNote,
                'status' => 'signed',
                'signed_at' => now(),
            ]
        );

        $this->createScreeningAlerts($visit, $providerNote, $screeningItems, $screeningOther);

        return redirect()
            ->route('provider.notes.index')
            ->with('success', 'Provider SOAP note saved successfully.');
    }

public function show(ProviderNote $providerNote)
{
    $user = auth()->user();
    abort_if(!$user, 403, 'Unauthorized.');
    abort_unless($providerNote->canBeViewedBy($user), 404);

    $providerNote->load(['visit.client', 'visit.caregiver']);

    $facilityId = session('facility_id') ?? ($user->facility_id ?? null);

    if ($facilityId && (int) ($providerNote->visit->facility_id ?? 0) !== (int) $facilityId) {
        abort(403, 'Unauthorized.');
    }

    preg_match('/BMI:\s*(\d+\.?\d*)/', $providerNote->note ?? '', $matches);
    $bmi = $matches[1] ?? null;

    $screenings = [];

    if (!empty($providerNote->screening_notes)) {
        $lines = explode("\n", $providerNote->screening_notes);

        foreach ($lines as $line) {
            $line = trim($line);

            if (str_starts_with($line, '-')) {
                $screenings[] = trim(str_replace('-', '', $line));
            }
        }
    }

    $codes = \App\Services\ClinicalCodingService::suggestCodes(
        $providerNote->note ?? '',
        $bmi,
        $screenings
    );
$savedCodes = $providerNote->codes()->get();

return view('provider.notes.show', compact('providerNote', 'codes', 'savedCodes'));
}
public function edit(ProviderNote $providerNote)
{
    $user = auth()->user();
    abort_if(!$user, 403, 'Unauthorized.');
    abort_unless($providerNote->isAccessibleBy($user), 404);

    $providerNote->load(['visit.client', 'visit.caregiver']);

    $facilityId = session('facility_id') ?? ($user->facility_id ?? null);

    if ($facilityId && (int) ($providerNote->visit->facility_id ?? 0) !== (int) $facilityId) {
        abort(403, 'Unauthorized.');
    }

    return view('provider.notes.edit', compact('providerNote'));
}
    public function update(Request $request, ProviderNote $providerNote)
    {
        $user = auth()->user();
        abort_if(!$user, 403, 'Unauthorized.');
        abort_unless($providerNote->isAccessibleBy($user), 404);

        $providerNote->load(['visit.client']);

$validated = $request->validate([
    'chief_complaint' => ['nullable', 'string'],
    'subjective' => ['nullable', 'string'],
    'objective' => ['nullable', 'string'],
    'screening_notes' => ['nullable', 'string'],
    'assessment' => ['nullable', 'string'],
    'plan' => ['nullable', 'string'],
]);

$client = $providerNote->visit?->client;

$clientName = $client?->name ?? 'Unknown Client';
$clientDob = $client?->date_of_birth ?? 'N/A';

$screeningNotes = $validated['screening_notes']
    ?? $providerNote->screening_notes
    ?? null;

$combinedNote = trim(
    "Client: " . $clientName . "\n" .
    "DOB: " . $clientDob . "\n\n" .
    "Chief Complaint: " . ($validated['chief_complaint'] ?? '') . "\n\n" .
    "S: " . ($validated['subjective'] ?? '') . "\n\n" .
    "O: " . ($validated['objective'] ?? '') . "\n\n" .
    "Screening & Immunization Review:\n" . ($screeningNotes ?: 'N/A') . "\n\n" .
    "A: " . ($validated['assessment'] ?? '') . "\n\n" .
    "P: " . ($validated['plan'] ?? '')
);

$providerNote->update([
    'chief_complaint' => $validated['chief_complaint'] ?? null,
    'subjective' => $validated['subjective'] ?? null,
    'objective' => $validated['objective'] ?? null,
    'screening_notes' => $screeningNotes,
    'assessment' => $validated['assessment'] ?? null,
    'plan' => $validated['plan'] ?? null,
    'note' => $combinedNote,
]);
        return redirect()
            ->route('provider.notes.show', $providerNote->id)
            ->with('success', 'Note updated successfully.');
    }

    private function createScreeningAlerts(
        Visit $visit,
        ProviderNote $providerNote,
        array $screeningItems,
        ?string $screeningOther
    ): void {
        if (empty($screeningItems) && empty($screeningOther)) {
            return;
        }

        Alert::withoutGlobalScopes()
            ->where('provider_note_id', $providerNote->id)
            ->where('type', 'preventive_screening')
            ->delete();

        foreach ($screeningItems as $item) {
            Alert::create([
                'organization_id' => $visit->organization_id ?: 1,
                'facility_id' => $visit->facility_id,
                'client_id' => $visit->client_id,
                'visit_id' => $visit->id,
                'caregiver_id' => $visit->caregiver_id,
                'provider_id' => $providerNote->provider_id,
                'provider_note_id' => $providerNote->id,
                'type' => 'preventive_screening',
                'title' => $item,
                'severity' => 'info',
                'message' => 'Preventive screening or immunization item reviewed/flagged: ' . $item,
                'resolved' => false,
            ]);
        }

        if (!empty($screeningOther)) {
            Alert::create([
                'organization_id' => $visit->organization_id ?: 1,
                'facility_id' => $visit->facility_id,
                'client_id' => $visit->client_id,
                'visit_id' => $visit->id,
                'caregiver_id' => $visit->caregiver_id,
                'provider_id' => $providerNote->provider_id,
                'provider_note_id' => $providerNote->id,
                'type' => 'preventive_screening',
                'title' => 'Other preventive care note',
                'severity' => 'info',
                'message' => $screeningOther,
                'resolved' => false,
            ]);
        }
    }
public function saveCodes(Request $request, \App\Models\ProviderNote $providerNote)
{
    abort_unless($providerNote->isAccessibleBy(auth()->user()), 404);

    $data = $request->validate([
        'icd' => ['nullable', 'array'],
        'icd.*' => ['string'],
        'cpt' => ['nullable', 'array'],
        'cpt.*' => ['string'],
    ]);

    $providerNote->codes()->delete();

    foreach (($data['icd'] ?? []) as $code) {
        $providerNote->codes()->create([
            'type' => 'icd',
            'code' => $code,
        ]);
    }

    foreach (($data['cpt'] ?? []) as $code) {
        $providerNote->codes()->create([
            'type' => 'cpt',
            'code' => $code,
        ]);
    }

    return response()->json([
        'success' => true,
        'saved' => $providerNote->codes()->count(),
    ]);
}
public function previous($visitId)
{
    $visit = \App\Models\Visit::findOrFail($visitId);

    $user = auth()->user();
    $linked = $user && ($user->role === 'super_admin'
        || in_array((int) $visit->facility_id, $user->linkedFacilityIds(), true));
    abort_unless($linked, 404);

    $notes = \App\Models\ProviderNote::with('visit')
        ->where('client_id', $visit->client_id)
        ->where('visit_id', '!=', $visitId)
        ->whereHas('visit', function ($q) use ($visit) {
            $q->where('facility_id', $visit->facility_id);
        })
        ->latest()
        ->take(5)
        ->get()
        ->map(function ($note) {
            return [
                'id' => $note->id,
                'visit_id' => $note->visit_id,
                'date' => optional($note->created_at)->format('m/d/Y'),
                'subjective' => $note->subjective,
                'objective' => $note->objective,
                'assessment' => $note->assessment,
                'plan' => $note->plan,
                'label' => 'Visit #' . $note->visit_id . ' — ' . optional($note->created_at)->format('m/d/Y'),
            ];
        })
        ->values();

    if ($notes->isEmpty()) {
        return response()->json([], 404);
    }

    return response()->json($notes);
}
}
