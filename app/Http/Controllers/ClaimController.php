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
        $totalPaid = (clone $real)->where('status', 'paid')->sum('estimated_amount');
        $totalPending = (clone $real)->where('status', 'submitted')->sum('estimated_amount');
        $totalDenied = (clone $real)->where('status', 'denied')->sum('estimated_amount');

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

        $claim = $this->ownedClaim($id)->load(['client', 'visit', 'providerNote', 'facility']);
        $healthProblems = $claim->healthProblems();
        $testMode = ! app(ClearinghouseService::class)->isLive();

        return view('provider.claims.show', compact('claim', 'healthProblems', 'testMode'));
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
            'estimated_amount' => config("billing.fee_schedule.{$cpt}"),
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

        $claim->update([
            'status' => 'submitted',
            'submitted_at' => now(),
            'external_id' => $service->submit($claim),
            'is_test' => ! $service->isLive(),
        ]);

        return back()->with('success', $service->isLive()
            ? 'Claim sent to the clearinghouse.'
            : 'TEST MODE: claim marked as sent, but it was NOT sent to insurance. Record the result by hand when you know it.');
    }

    public function markPaid($id)
    {
        $user = auth()->user();
        abort_if(!$user, 403, 'Unauthorized.');

        $claim = $this->ownedClaim($id);

        $claim->update([
            'status' => 'paid',
            'paid_at' => now(),
            'denial_reason' => null,
        ]);

        return back()->with('success', 'Claim marked as PAID.');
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
