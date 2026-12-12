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
            'end_date' => $insurance->end_date ?? today(config('app.local_timezone')),
        ]);

        return redirect()->route('provider.insurance.index', $client)->with('success', 'Insurance ended. It stays in the history.');
    }

    /**
     * Real-time coverage check with the insurer (through Claim.MD).
     */
    public function check(Client $client, PatientInsurance $insurance, \App\Services\ClearinghouseService $service, \App\Services\Billing\ClaimMdClient $claimMd)
    {
        abort_unless((int) $insurance->client_id === (int) $client->id, 404);
        $back = redirect()->route('provider.insurance.index', $client);

        if (! $service->isLive()) {
            return $back->with('error', 'Coverage checks start once Claim.MD is connected. ' . $service->whyNotLive());
        }

        $provider = auth()->user();
        if ($problems = $provider->billingProblems()) {
            return $back->with('error', 'Finish your billing profile first: ' . implode(' ', $problems));
        }
        if (! $insurance->payer_id) {
            return $back->with('error', "Add the insurer's Payer ID first.");
        }

        $self = $insurance->subscriber_relationship === 'self';
        [$insLast, $insFirst] = $this->splitName($self ? $client->name : $insurance->subscriber_name);
        $fields = [
            'ins_name_l' => $insLast,
            'ins_name_f' => $insFirst,
            'ins_number' => $insurance->member_id,
            'payerid' => $insurance->payer_id,
            'pat_rel' => $self ? '18' : 'G8',
            'fdos' => now()->format('Ymd'),
            'prov_npi' => $provider->npi,
            'prov_taxid' => preg_replace('/\D/', '', (string) $provider->tax_id),
            'prov_taxid_type' => 'E',
        ];
        $dob = $self ? $client->date_of_birth : $insurance->subscriber_dob;
        if ($dob) {
            $fields['ins_dob'] = \Illuminate\Support\Carbon::parse($dob)->format('Ymd');
        }
        if (! $self) {
            [$patLast, $patFirst] = $this->splitName($client->name);
            $fields += ['pat_name_l' => $patLast, 'pat_name_f' => $patFirst];
            if ($client->date_of_birth) {
                $fields['pat_dob'] = $client->date_of_birth->format('Ymd');
            }
        }

        try {
            $reply = $claimMd->eligibility($fields);
        } catch (\Throwable $e) {
            report($e);

            return $back->with('error', 'Coverage check failed: ' . $e->getMessage());
        }

        $codes = array_column(\App\Services\Billing\ClaimMdClient::records($reply, ['benefit_code']), 'benefit_code');
        $status = in_array('1', $codes, true) ? 'active' : (in_array('6', $codes, true) ? 'inactive' : 'unknown');
        $plan = \App\Services\Billing\ClaimMdClient::find($reply, 'plan_desc')
            ?? \App\Services\Billing\ClaimMdClient::find($reply, 'plan_name');

        $insurance->update([
            'eligibility_checked_at' => now(),
            'eligibility_status' => $status,
            'eligibility_summary' => trim(($plan ? "Plan: {$plan}. " : '') . 'Checked with the insurer on ' . now()->format('M j, Y g:i A') . '.'),
        ]);

        $message = [
            'active' => 'Coverage is ACTIVE today.',
            'inactive' => 'Coverage is NOT active. Check with the patient or family before billing.',
            'unknown' => 'The insurer answered but did not say clearly. See Claim.MD for details.',
        ][$status];

        return $back->with($status === 'active' ? 'success' : 'error', $message);
    }

    private function splitName(?string $name): array
    {
        $parts = preg_split('/\s+/', trim((string) $name)) ?: [];
        $last = count($parts) > 1 ? array_pop($parts) : ($parts[0] ?? '');

        return [$last, implode(' ', $parts)];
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
            'subscriber_sex' => ['nullable', Rule::in(['M', 'F', 'U'])],
            'subscriber_address' => ['required', 'string', 'max:160'],
            'subscriber_city' => ['required', 'string', 'max:80'],
            'subscriber_state' => ['required', 'alpha', 'size:2'],
            'subscriber_zip' => ['required', 'regex:/^\d{5}(-\d{4})?$/'],
            'effective_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:effective_date'],
        ], [
            'payer_name.required' => 'Type the insurance company or program, for example "Washington Apple Health".',
            'member_id.required' => "Type the member ID from the patient's insurance card.",
            'subscriber_name.required_unless' => 'Type the policy holder\'s name.',
            'subscriber_dob.required_unless' => 'Type the policy holder\'s date of birth.',
            'subscriber_address.required' => "Type the policy holder's street address (for a resident, usually the home's address).",
            'subscriber_zip.regex' => 'Use a 5-digit ZIP code.',
        ]);

        $data['member_id'] = strtoupper(trim($data['member_id']));
        $data['subscriber_state'] = strtoupper($data['subscriber_state']);

        return $data;
    }
}
