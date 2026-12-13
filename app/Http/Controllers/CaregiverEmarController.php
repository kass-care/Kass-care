<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\EmarAdministration;
use App\Models\Medication;
use App\Support\MedStock;
use Illuminate\Http\Request;

class CaregiverEmarController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        abort_if(!$user, 403);

        $facilityId = session('facility_id') ?? $user->facility_id;

        $clients = Client::current()->where('facility_id', $facilityId)
            ->with(['medications' => function ($query) {
                $query->where('status', 'active')
                    ->orderBy('medication_name');
            }])
            ->orderBy('name')
            ->get();

        $today = now(config('app.local_timezone'))->toDateString();

        $administrations = EmarAdministration::where('facility_id', $facilityId)
            ->whereDate('scheduled_date', $today)
            ->get()
            ->groupBy(fn ($row) => $row->medication_id . '|' . ($row->scheduled_time ?? ''));

        // As-needed doses today, and follow-ups still to answer ("did it work?").
        $prnToday = EmarAdministration::with('caregiver:id,name')->where('facility_id', $facilityId)
            ->whereDate('scheduled_date', $today)->where('scheduled_time', 'PRN')
            ->orderByDesc('administered_at')->get()->groupBy('medication_id');
        $followUps = EmarAdministration::with(['medication:id,medication_name,dose', 'client:id,name'])
            ->where('facility_id', $facilityId)->where('scheduled_time', 'PRN')->where('status', 'given')
            ->whereNull('prn_effect')->where('administered_at', '>=', now()->subDay())
            ->orderBy('administered_at')->get();
        $hasControlled = $clients->flatMap->medications->contains('is_controlled', true);

        return view('caregiver.emar.index', compact(
            'clients',
            'today',
            'administrations',
            'prnToday',
            'followUps',
            'hasControlled'
        ));
    }

    public function administer(Request $request, Medication $medication)
    {
        $user = auth()->user();
        abort_if(!$user, 403);

        $facilityId = session('facility_id') ?? $user->facility_id;

        abort_if((int) $medication->client->facility_id !== (int) $facilityId, 403);

        $validated = $request->validate([
            'scheduled_time' => ['nullable', 'string', 'max:100'],
            'status' => ['required', 'in:given,refused,held,missed,side_effects'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'prn_reason' => ['nullable', 'string', 'max:300'],
        ]);

        $today = now(config('app.local_timezone'))->toDateString();
        $isPrn = $medication->is_prn || ($validated['scheduled_time'] ?? '') === 'PRN';

        // "As needed": every dose is its own record, with why it was given and a follow-up.
        if ($isPrn) {
            if ($validated['status'] === 'given' && trim((string) ($validated['prn_reason'] ?? '')) === '') {
                return back()->withInput()->withErrors(['prn_reason' => __('Write why this as-needed medicine was given.')]);
            }
            $row = EmarAdministration::create([
                'facility_id' => $facilityId,
                'client_id' => $medication->client_id,
                'medication_id' => $medication->id,
                'scheduled_date' => $today,
                'scheduled_time' => 'PRN',
                'caregiver_id' => $user->id,
                'status' => $validated['status'],
                'administered_at' => now(),
                'notes' => $validated['notes'] ?? null,
                'prn_reason' => $validated['prn_reason'] ?? null,
                'prn_followup_due_at' => $validated['status'] === 'given' ? now()->addMinutes((int) config('care_watch.prn_followup_minutes', 60)) : null,
            ]);
            if ($validated['status'] === 'given') {
                MedStock::record($medication, 'given', -max(1, (int) $medication->units_per_dose), ['emar_id' => $row->id]);
            }

            return back()->with('success', $validated['status'] === 'given'
                ? __('Given. Please check in about an hour whether it worked.')
                : __('Medication administration recorded.'));
        }

        $existing = EmarAdministration::where([
            'facility_id' => $facilityId,
            'client_id' => $medication->client_id,
            'medication_id' => $medication->id,
            'scheduled_date' => $today,
            'scheduled_time' => $validated['scheduled_time'] ?? null,
        ])->first();
        $wasGiven = $existing?->status === 'given';

        $row = EmarAdministration::updateOrCreate(
            [
                'facility_id' => $facilityId,
                'client_id' => $medication->client_id,
                'medication_id' => $medication->id,
                'scheduled_date' => $today,
                'scheduled_time' => $validated['scheduled_time'] ?? null,
            ],
            [
                'caregiver_id' => $user->id,
                'status' => $validated['status'],
                'administered_at' => now(),
                'notes' => $validated['notes'] ?? null,
            ]
        );

        // Keep the stock right, also when a dose is re-signed.
        $units = max(1, (int) $medication->units_per_dose);
        if (! $wasGiven && $validated['status'] === 'given') {
            MedStock::record($medication, 'given', -$units, ['emar_id' => $row->id]);
        } elseif ($wasGiven && $validated['status'] !== 'given') {
            MedStock::record($medication, 'returned', $units, ['emar_id' => $row->id, 'note' => 'Re-signed as ' . $validated['status']]);
        }

        return back()->with('success', __('Medication administration recorded.'));
    }

    /** Record whether an as-needed dose worked. */
    public function prnFollowup(Request $request, EmarAdministration $administration)
    {
        $user = auth()->user();
        $facilityId = session('facility_id') ?? $user->facility_id;
        abort_if((int) $administration->facility_id !== (int) $facilityId, 403);
        abort_if($administration->scheduled_time !== 'PRN' || $administration->status !== 'given', 403);

        $data = $request->validate([
            'prn_effect' => ['required', 'in:' . implode(',', array_keys(EmarAdministration::PRN_EFFECTS))],
            'prn_effect_note' => ['nullable', 'string', 'max:500'],
        ]);
        $administration->forceFill($data + ['prn_effect_at' => now(), 'prn_effect_by' => $user->id])->save();

        return back()->with('success', __('Follow-up saved.'));
    }

    /** Controlled-medicine count at shift change. */
    public function countForm()
    {
        $meds = $this->controlledMeds();

        return view('caregiver.emar.count', compact('meds'));
    }

    public function countStore(Request $request)
    {
        $meds = $this->controlledMeds()->keyBy('id');
        $data = $request->validate([
            'witness_name' => ['required', 'string', 'max:120'],
            'counted' => ['required', 'array'],
            'counted.*' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'note' => ['nullable', 'array'],
            'note.*' => ['nullable', 'string', 'max:500'],
        ], [], ['witness_name' => __('witness')]);

        $done = 0;
        $off = 0;
        foreach ($data['counted'] as $id => $counted) {
            if ($counted === null || $counted === '' || ! $meds->has($id)) {
                continue;
            }
            $r = MedStock::count($meds[$id], (int) $counted, $data['witness_name'], $data['note'][$id] ?? null);
            $done++;
            $off += $r['difference'] !== 0;
        }
        if (! $done) {
            return back()->withInput()->with('error', __('Enter at least one count.'));
        }

        return redirect()->route('caregiver.emar.count')->with($off ? 'error' : 'success', $off
            ? __(':n count(s) did not match. Your manager has been alerted.', ['n' => $off])
            : __('Count saved. Everything matches.'));
    }

    private function controlledMeds()
    {
        $user = auth()->user();
        $facilityId = session('facility_id') ?? $user->facility_id;
        $clientIds = Client::current()->where('facility_id', $facilityId)->pluck('name', 'id');

        return Medication::whereIn('client_id', $clientIds->keys())->where('status', 'active')->where('is_controlled', true)
            ->orderBy('client_id')->orderBy('medication_name')->get()
            ->each(fn ($m) => $m->client_name = $clientIds[$m->client_id] ?? '');
    }
}
