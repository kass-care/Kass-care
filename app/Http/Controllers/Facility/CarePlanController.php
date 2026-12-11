<?php

namespace App\Http\Controllers\Facility;

use App\Http\Controllers\Controller;
use App\Models\CarePlan;
use App\Models\Client;
use App\Support\Tenant;
use Illuminate\Http\Request;

/**
 * Negotiated Care Plans for adult family home residents.
 * Draft -> signed by the home and the resident (or representative) -> active.
 * A revision starts a new draft from the active plan; the old one is archived
 * when the new one is signed, so the history is kept.
 */
class CarePlanController extends Controller
{
    private function facilityId(): int
    {
        $id = Tenant::selectedFacilityId(auth()->user());
        abort_unless($id, 403, 'Please choose a facility first.');

        return $id;
    }

    private function resident($clientId): Client
    {
        return Client::withoutGlobalScopes()->where('facility_id', $this->facilityId())->findOrFail($clientId);
    }

    private function plan($planId): CarePlan
    {
        return CarePlan::where('facility_id', $this->facilityId())->findOrFail($planId);
    }

    public function index()
    {
        $facilityId = $this->facilityId();
        $residents = Client::withoutGlobalScopes()->where('facility_id', $facilityId)->orderBy('name')->get();
        $plans = CarePlan::where('facility_id', $facilityId)->whereIn('status', ['active', 'draft'])
            ->orderByDesc('version')->get()->groupBy('client_id');

        $rows = $residents->map(function ($r) use ($plans) {
            $p = $plans->get($r->id, collect());

            return (object) ['resident' => $r, 'active' => $p->firstWhere('status', 'active'), 'draft' => $p->firstWhere('status', 'draft')];
        });

        $counts = [
            'missing' => $rows->filter(fn ($x) => ! $x->active)->count(),
            'overdue' => $rows->filter(fn ($x) => $x->active?->reviewState() === 'overdue')->count(),
            'due_soon' => $rows->filter(fn ($x) => $x->active?->reviewState() === 'due_soon')->count(),
        ];

        return view('facility.care-plans.index', compact('rows', 'counts'));
    }

    /** Start a plan (or a revision of the active one). */
    public function create($clientId)
    {
        $resident = $this->resident($clientId);
        if ($draft = CarePlan::where('client_id', $resident->id)->where('status', 'draft')->first()) {
            return redirect()->route('facility.care-plans.edit', $draft);
        }

        $from = CarePlan::activeFor($resident->id);
        $plan = new CarePlan($from ? $from->only([
            'plan_type', 'move_in_date', 'medication_support', 'sections', 'resident_strengths', 'resident_goals',
            'advance_directives', 'emergency_evacuation', 'other_notes', 'participants',
        ]) : ['plan_type' => 'preliminary']);
        $plan->client_id = $resident->id;

        return view('facility.care-plans.form', ['plan' => $plan, 'resident' => $resident, 'revisionOf' => $from]);
    }

    public function store(Request $request, $clientId)
    {
        $resident = $this->resident($clientId);
        abort_if(CarePlan::where('client_id', $resident->id)->where('status', 'draft')->exists(), 409, 'A draft already exists for this resident.');

        $plan = new CarePlan($this->validated($request));
        $plan->forceFill([
            'client_id' => $resident->id,
            'facility_id' => $resident->facility_id,
            'version' => (int) CarePlan::where('client_id', $resident->id)->max('version') + 1,
            'status' => 'draft',
            'created_by' => auth()->id(),
            'updated_by' => auth()->id(),
        ])->save();

        return redirect()->route('facility.care-plans.show', $plan)->with('success', 'Care plan draft saved. Review it with the resident, then sign it to make it active.');
    }

    public function edit($planId)
    {
        $plan = $this->plan($planId);
        abort_unless($plan->status === 'draft', 403, 'Only a draft can be changed. Start a revision instead.');

        return view('facility.care-plans.form', ['plan' => $plan, 'resident' => $plan->client, 'revisionOf' => null]);
    }

    public function update(Request $request, $planId)
    {
        $plan = $this->plan($planId);
        abort_unless($plan->status === 'draft', 403, 'Only a draft can be changed. Start a revision instead.');
        $plan->fill($this->validated($request))->forceFill(['updated_by' => auth()->id()])->save();

        return redirect()->route('facility.care-plans.show', $plan)->with('success', 'Care plan draft saved.');
    }

    public function show($planId)
    {
        $plan = $this->plan($planId);
        $history = CarePlan::where('client_id', $plan->client_id)->orderByDesc('version')->get(['id', 'version', 'status', 'effective_date', 'updated_at']);

        return view('facility.care-plans.show', ['plan' => $plan, 'resident' => $plan->client, 'history' => $history]);
    }

    /** Both signatures make the draft the active plan; the old active plan is archived. */
    public function sign(Request $request, $planId)
    {
        $plan = $this->plan($planId);
        abort_unless($plan->status === 'draft', 403, 'This plan is already signed.');

        $data = $request->validate([
            'provider_signed_name' => ['required', 'string', 'max:120'],
            'resident_signed_name' => ['required', 'string', 'max:120'],
            'resident_signed_relationship' => ['required', 'string', 'max:60'],
            'effective_date' => ['required', 'date'],
            'next_review_date' => ['required', 'date', 'after:effective_date'],
            'confirm' => ['accepted'],
        ], ['confirm.accepted' => 'Please confirm the resident or their representative took part and agrees.']);

        unset($data['confirm']);
        CarePlan::where('client_id', $plan->client_id)->where('status', 'active')->update(['status' => 'archived']);
        $plan->forceFill($data + [
            'status' => 'active',
            'provider_signed_at' => now(),
            'resident_signed_at' => now(),
            'updated_by' => auth()->id(),
        ])->save();

        return redirect()->route('facility.care-plans.show', $plan)->with('success', 'Care plan signed and active. Caregivers can now see it.');
    }

    private function validated(Request $request): array
    {
        $sectionKeys = array_keys(config('care_plan.sections'));
        $data = $request->validate([
            'plan_type' => ['required', 'in:preliminary,full'],
            'move_in_date' => ['nullable', 'date'],
            'review_reason' => ['nullable', 'string', 'max:120'],
            'medication_support' => ['nullable', 'in:' . implode(',', array_keys(config('care_plan.medication_support')))],
            'resident_strengths' => ['nullable', 'string', 'max:5000'],
            'resident_goals' => ['nullable', 'string', 'max:5000'],
            'advance_directives' => ['nullable', 'string', 'max:5000'],
            'emergency_evacuation' => ['nullable', 'string', 'max:5000'],
            'other_notes' => ['nullable', 'string', 'max:10000'],
            'participants' => ['nullable', 'string', 'max:500'],
            'sections' => ['nullable', 'array'],
            'sections.*' => ['array'],
            'sections.*.*' => ['nullable', 'string', 'max:5000'],
        ]);

        // keep only known areas and fields, drop empty ones
        $fields = ['needs', 'can_do', 'preferences', 'support', 'who', 'how_often'];
        $clean = [];
        foreach ($sectionKeys as $key) {
            $row = array_intersect_key($data['sections'][$key] ?? [], array_flip($fields));
            $row = array_filter(array_map(fn ($v) => trim((string) $v), $row), 'strlen');
            if ($row) {
                $clean[$key] = $row;
            }
        }
        $data['sections'] = $clean;

        return $data;
    }
}
