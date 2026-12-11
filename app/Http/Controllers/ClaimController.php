<?php

namespace App\Http\Controllers;

use App\Models\Claim;
use App\Models\ProviderNote;
use App\Services\ClearinghouseService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ClaimController extends Controller
{
    /**
     * A claim this user is allowed to see, or a 404 (we don't even say it exists).
     */
    private function ownedClaim($id): Claim
    {
        return Claim::visibleTo(auth()->user())->findOrFail($id);
    }

    public function index()
    {
        $user = auth()->user();
        abort_if(!$user, 403, 'Unauthorized.');

        $claims = Claim::with(['client', 'visit', 'providerNote', 'facility'])
            ->visibleTo($user)
            ->latest()
            ->get();

        // Money totals: ONLY this provider's own claims, real claims only (no TEST claims).
        $real = Claim::visibleTo($user)->where('is_test', false);
        $totalPaid = (clone $real)->where('status', 'paid')->sum('paid_amount');
        $totalPending = (clone $real)->where('status', 'submitted')->sum('billed_amount');
        $totalDenied = (clone $real)->where('status', 'denied')->sum('billed_amount');

        $testMode = ! app(ClearinghouseService::class)->isLive();

        return view('provider.claims.index', compact(
            'claims',
            'totalPaid',
            'totalPending',
            'totalDenied',
            'testMode'
        ));
    }

    public function show($id)
    {
        $user = auth()->user();
        abort_if(!$user, 403, 'Unauthorized.');

        $claim = $this->ownedClaim($id)->load(['client', 'visit', 'providerNote', 'facility', 'insurance', 'provider']);

        // A draft made before the fee was set picks the fee up automatically.
        if ($claim->status === 'draft' && (float) $claim->billed_amount <= 0 && $claim->cpt_code) {
            $fee = ($claim->provider ?? $user)->feeFor($claim->cpt_code);
            if ($fee) {
                $claim->update([
                    'billed_amount' => $fee,
                    'estimated_amount' => $claim->estimated_amount ?: $fee,
                ]);
            }
        }

        $healthProblems = $claim->healthProblems();
        $testMode = ! app(ClearinghouseService::class)->isLive();
        $insurances = $claim->client_id
            ? \App\Models\PatientInsurance::where('client_id', $claim->client_id)->where('is_active', true)->orderBy('priority')->get()
            : collect();

        $whyNotLive = app(ClearinghouseService::class)->whyNotLive();

        return view('provider.claims.show', compact('claim', 'healthProblems', 'testMode', 'insurances', 'whyNotLive'));
    }

    public function store(Request $request, $noteId)
    {
        $user = auth()->user();
        abort_if(!$user, 403, 'Unauthorized.');

        $note = ProviderNote::with('visit.client', 'visit.facility')->findOrFail($noteId);
        abort_unless($note->isAccessibleBy($user), 404);

        // One open claim per note: stops double billing the same visit.
        $existing = Claim::where('provider_note_id', $note->id)
            ->whereIn('status', ['draft', 'submitted', 'paid'])
            ->first();
        if ($existing) {
            return redirect()
                ->route('provider.claims.show', $existing->id)
                ->with('error', 'This note already has a claim. Open it here instead of making a second one.');
        }

        $levels = array_keys(config('billing.mdm_levels'));
        $places = array_keys(config('billing.places_of_service'));

        $data = $request->validate([
            'patient_type' => ['required', Rule::in(['new', 'established'])],
            'mdm_level' => ['required', Rule::in($levels)],
            'pos_code' => ['required', Rule::in($places)],
            'icd_codes' => ['required', 'string', 'max:500'],
        ], [
            'mdm_level.required' => 'Choose the visit level (medical decision making). KassCare does not pick it for you.',
            'pos_code.required' => 'Choose where the visit happened (place of service).',
            'icd_codes.required' => 'Add at least one diagnosis (ICD-10) code.',
        ]);

        $cpt = config("billing.residence_visit_codes.{$data['patient_type']}.{$data['mdm_level']}");
        $icdCodes = array_values(array_filter(array_map(
            fn ($code) => strtoupper(trim($code)),
            explode(',', $data['icd_codes'])
        )));

        $visit = $note->visit;
        $client = $visit?->client ?? $note->client;
        $insurance = $client ? \App\Models\PatientInsurance::primaryFor($client->id) : null;

        $claim = Claim::create([
            'client_id' => $client?->id,
            'visit_id' => $visit?->id,
            'provider_note_id' => $note->id,
            'provider_id' => $user->id,
            'facility_id' => $visit?->facility_id,
            'claim_number' => 'CLM-' . strtoupper(Str::random(8)),
            'status' => 'draft',
            'icd_codes' => $icdCodes,
            'cpt_code' => $cpt,
            'pos_code' => $data['pos_code'],
            'patient_type' => $data['patient_type'],
            'mdm_level' => $data['mdm_level'],
            'billing_notes' => 'Visit level chosen by the provider: '
                . config("billing.mdm_levels.{$data['mdm_level']}") . ' medical decision making, '
                . $data['patient_type'] . ' patient.',
            'estimated_amount' => $user->feeFor($cpt),
            'billed_amount' => $user->feeFor($cpt),
            'patient_insurance_id' => $insurance?->id,
            'payer_name' => $insurance?->payer_name,
            'member_id' => $insurance?->member_id,
        ]);

        // Remember this facility's place of service for next time.
        if ($visit?->facility && empty($visit->facility->place_of_service)) {
            $visit->facility->forceFill(['place_of_service' => $data['pos_code']])->save();
        }

        return redirect()
            ->route('provider.claims.show', $claim->id)
            ->with('success', 'Claim created as a draft. Check the Claim Health Check, then send it.');
    }

    public function submit($id)
    {
        $user = auth()->user();
        abort_if(!$user, 403, 'Unauthorized.');

        $claim = $this->ownedClaim($id)->load('providerNote');

        if ($claim->status !== 'draft') {
            return back()->with('error', 'Only draft claims can be sent.');
        }

        $problems = $claim->healthProblems();
        if (! empty($problems)) {
            return back()->with('error', 'Fix these first: ' . implode(' ', $problems));
        }

        $service = app(ClearinghouseService::class);

        try {
            $trackingNumber = $service->submit($claim);
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'The claim was NOT sent: ' . $e->getMessage() . ' It is still a draft, so you can try again.');
        }

        $claim->update([
            'status' => 'submitted',
            'submitted_at' => now(),
            'external_id' => $trackingNumber,
            'is_test' => ! $service->isLive(),
            'clearinghouse_status' => $service->isLive() ? 'sent' : null,
            'clearinghouse_message' => null,
        ]);

        return back()->with('success', $service->isLive()
            ? 'Claim sent to the clearinghouse.'
            : 'TEST MODE: claim marked as sent, but it was NOT sent to insurance. Record the result by hand when you know it.');
    }

    /**
     * Record the payer's payment: how much was paid, written off and left
     * for the patient, with the check/EFT number and date.
     */
    public function markPaid(Request $request, $id)
    {
        $user = auth()->user();
        abort_if(!$user, 403, 'Unauthorized.');

        $claim = $this->ownedClaim($id);

        $data = $request->validate([
            'paid_amount' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'adjustment_amount' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'patient_responsibility' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'payment_reference' => ['nullable', 'string', 'max:80'],
            'payment_date' => ['required', 'date', 'before_or_equal:today'],
        ], [
            'paid_amount.required' => 'Type the amount the insurance paid (0 if nothing).',
            'payment_date.required' => 'Choose the date the payment arrived.',
        ]);

        $claim->update([
            'status' => 'paid',
            'paid_at' => now(),
            'paid_amount' => $data['paid_amount'],
            'adjustment_amount' => $data['adjustment_amount'] ?? null,
            'patient_responsibility' => $data['patient_responsibility'] ?? null,
            'payment_reference' => $data['payment_reference'] ?? null,
            'payment_date' => $data['payment_date'],
            'denial_reason' => null,
        ]);

        return back()->with('success', 'Payment of $' . number_format((float) $data['paid_amount'], 2) . ' recorded.');
    }

    /**
     * Download the claim as a standard 837P file (test envelope), to check
     * it or upload it by hand in the Claim.MD portal.
     */
    public function download837($id)
    {
        $claim = $this->ownedClaim($id);

        if ($problems = $claim->healthProblems()) {
            return back()->with('error', 'Fix the Claim Health Check first: ' . implode(' ', $problems));
        }

        $x12 = app(ClearinghouseService::class)->claimFile($claim);

        return response($x12, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $claim->claim_number . '.837"',
        ]);
    }

    /**
     * Attach (or change) the insurance a draft claim bills.
     */
    public function attachInsurance(Request $request, $id)
    {
        $claim = $this->ownedClaim($id);
        abort_unless($claim->status === 'draft', 403, 'Only draft claims can change insurance.');

        $data = $request->validate(['patient_insurance_id' => ['required', 'integer']]);
        $insurance = \App\Models\PatientInsurance::where('client_id', $claim->client_id)->findOrFail($data['patient_insurance_id']);

        $claim->update([
            'patient_insurance_id' => $insurance->id,
            'payer_name' => $insurance->payer_name,
            'member_id' => $insurance->member_id,
            // pick up a fee set since the claim was made
            'billed_amount' => $claim->billed_amount ?: auth()->user()->feeFor($claim->cpt_code),
            'estimated_amount' => $claim->estimated_amount ?: auth()->user()->feeFor($claim->cpt_code),
        ]);

        return back()->with('success', "Insurance attached: {$insurance->payer_name}.");
    }

    /**
     * Fix and resend: a denied claim goes back to draft so it can be
     * corrected, checked again and resent. The denial stays in the notes.
     */
    public function reopen($id)
    {
        $claim = $this->ownedClaim($id);
        abort_unless($claim->status === 'denied', 403, 'Only denied claims can be reopened.');

        $user = auth()->user();
        $insurance = $claim->client_id ? \App\Models\PatientInsurance::primaryFor($claim->client_id) : null;

        $claim->update([
            'status' => 'draft',
            'resubmission_count' => (int) $claim->resubmission_count + 1,
            'billing_notes' => trim(($claim->billing_notes ?? '') . "\n"
                . now()->format('M j, Y') . ': reopened to fix denial'
                . ($claim->denial_reason ? " ({$claim->denial_reason})" : '') . '.'),
            'submitted_at' => null,
            'denied_at' => null,
            'external_id' => null,
            'patient_insurance_id' => $insurance?->id ?? $claim->patient_insurance_id,
            'payer_name' => $insurance?->payer_name ?? $claim->payer_name,
            'member_id' => $insurance?->member_id ?? $claim->member_id,
            'billed_amount' => $claim->billed_amount ?: $user->feeFor($claim->cpt_code),
        ]);

        return back()->with('success', 'Claim reopened as a draft. Fix what the payer asked for, check the Claim Health Check, then send it again.');
    }

    public function markDenied(Request $request, $id)
    {
        $user = auth()->user();
        abort_if(!$user, 403, 'Unauthorized.');

        $claim = $this->ownedClaim($id);

        $data = $request->validate([
            'denial_reason' => ['nullable', 'string', 'max:255'],
            'payer_message' => ['nullable', 'string', 'max:2000'],
        ]);

        $claim->update([
            'status' => 'denied',
            'denied_at' => now(),
            'denial_reason' => $data['denial_reason'] ?? null,
            'payer_message' => $data['payer_message'] ?? null,
        ]);

        return back()->with('error', 'Claim marked as DENIED.');
    }
}
