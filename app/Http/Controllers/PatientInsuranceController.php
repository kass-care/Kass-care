<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\PatientInsurance;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * A patient's insurance (who pays). Only providers who can see the patient
 * reach this: {client} is loaded through the Client visibility rules.
 */
class PatientInsuranceController extends Controller
{
    public function index(Client $client)
    {
        $insurances = PatientInsurance::where('client_id', $client->id)
            ->orderByDesc('is_active')->orderBy('priority')->latest('id')->get();

        return view('provider.insurance.index', [
            'patient' => $client,
            'patientName' => $client->name ?? trim(($client->first_name ?? '') . ' ' . ($client->last_name ?? '')),
            'insurances' => $insurances,
            'planTypes' => PatientInsurance::PLAN_TYPES,
            'relationships' => PatientInsurance::RELATIONSHIPS,
        ]);
    }

    public function store(Request $request, Client $client)
    {
        $data = $this->validated($request);

        PatientInsurance::create($data + [
            'client_id' => $client->id,
            'is_active' => true,
            'created_by' => auth()->id(),
        ]);

        return redirect()->route('provider.insurance.index', $client)->with('success', 'Insurance saved.');
    }

    public function update(Request $request, Client $client, PatientInsurance $insurance)
    {
        abort_unless((int) $insurance->client_id === (int) $client->id, 404);

        $insurance->update($this->validated($request));

        return redirect()->route('provider.insurance.index', $client)->with('success', 'Insurance updated.');
    }

    /** End an insurance (kept for history, no longer billed). */
    public function end(Client $client, PatientInsurance $insurance)
    {
        abort_unless((int) $insurance->client_id === (int) $client->id, 404);

        $insurance->update([
            'is_active' => false,
            'end_date' => $insurance->end_date ?? today(),
        ]);

        return redirect()->route('provider.insurance.index', $client)->with('success', 'Insurance ended. It stays in the history.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'priority' => ['required', Rule::in(['primary', 'secondary'])],
            'plan_type' => ['required', Rule::in(array_keys(PatientInsurance::PLAN_TYPES))],
            'payer_name' => ['required', 'string', 'max:120'],
            'payer_id' => ['nullable', 'string', 'max:40'],
            'member_id' => ['required', 'string', 'max:60'],
            'group_number' => ['nullable', 'string', 'max:60'],
            'subscriber_relationship' => ['required', Rule::in(array_keys(PatientInsurance::RELATIONSHIPS))],
            'subscriber_name' => ['nullable', 'required_unless:subscriber_relationship,self', 'string', 'max:120'],
            'subscriber_dob' => ['nullable', 'required_unless:subscriber_relationship,self', 'date', 'before:today'],
            'effective_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:effective_date'],
        ], [
            'payer_name.required' => 'Type the insurance company or program, for example "Washington Apple Health".',
            'member_id.required' => "Type the member ID from the patient's insurance card.",
            'subscriber_name.required_unless' => 'Type the policy holder\'s name.',
            'subscriber_dob.required_unless' => 'Type the policy holder\'s date of birth.',
        ]);

        $data['member_id'] = strtoupper(trim($data['member_id']));

        return $data;
    }
}
