<?php

namespace App\Http\Controllers;

use App\Models\Claim;
use App\Models\ProviderNote;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

/**
 * Provider billing: the money summary, visits never billed, denials to fix,
 * and the provider's billing profile (NPI, Tax ID, address, fees).
 */
class ProviderBillingController extends Controller
{
    public function home()
    {
        $user = auth()->user();

        $claims = Claim::visibleTo($user)->where('is_test', false);

        $monthStart = now()->startOfMonth();
        $paidThisMonth = (clone $claims)->where('status', 'paid')
            ->whereDate('payment_date', '>=', $monthStart)->sum('paid_amount');
        $paidThisMonthCount = (clone $claims)->where('status', 'paid')
            ->whereDate('payment_date', '>=', $monthStart)->count();
        $waitingCount = (clone $claims)->where('status', 'submitted')->count();
        $waitingAmount = (clone $claims)->where('status', 'submitted')->sum('billed_amount');
        $draftCount = Claim::visibleTo($user)->where('status', 'draft')->count();

        // Average days from sending to payment (last 90 days of payments).
        $paidRecently = (clone $claims)->where('status', 'paid')
            ->whereNotNull('submitted_at')->whereNotNull('payment_date')
            ->whereDate('payment_date', '>=', now()->subDays(90))
            ->get(['submitted_at', 'payment_date']);
        $avgDaysToPay = $paidRecently->isEmpty() ? null
            : (int) round($paidRecently->avg(fn ($c) => $c->submitted_at->startOfDay()->diffInDays($c->payment_date)));

        $denied = Claim::visibleTo($user)->with('client')
            ->where('status', 'denied')->latest('denied_at')->take(20)->get();

        // Money left on the table: signed notes (last 120 days) with no open claim.
        $claimedNoteIds = Claim::whereNotNull('provider_note_id')
            ->whereIn('status', ['draft', 'submitted', 'paid'])
            ->pluck('provider_note_id');

        $unbilled = ProviderNote::with('visit.client')
            ->where('provider_id', $user->id)
            ->where(fn ($q) => $q->where('status', 'signed')->orWhereNotNull('signed_at'))
            ->where('created_at', '>=', now()->subDays(120))
            ->whereNotIn('id', $claimedNoteIds)
            ->latest()
            ->take(50)
            ->get();

        $unbilledValue = $unbilled->count() * (float) ($user->feeFor(config('billing.residence_visit_codes.established.moderate')) ?? 0);

        $canBill = in_array($user->plan, ['provider_pro'], true) || $user->role === 'super_admin';

        return view('provider.billing.home', compact(
            'paidThisMonth', 'paidThisMonthCount', 'waitingCount', 'waitingAmount', 'draftCount',
            'avgDaysToPay', 'denied', 'unbilled', 'unbilledValue', 'canBill'
        ) + ['profileProblems' => $user->billingProblems()]);
    }

    public function profile()
    {
        $user = auth()->user();

        $codes = [];
        foreach (config('billing.residence_visit_codes') as $type => $levels) {
            foreach ($levels as $level => $code) {
                $codes[$code] = ucfirst($type) . ' patient, ' . config("billing.mdm_levels.{$level}") . ' visit';
            }
        }

        return view('provider.billing.profile', [
            'user' => $user,
            'codes' => $codes,
            'fees' => $user->fee_schedule ?? [],
            'hasTaxId' => ! empty($user->tax_id),
            'taxIdLast4' => $user->tax_id ? substr(preg_replace('/\D/', '', $user->tax_id), -4) : null,
        ]);
    }

    public function updateProfile(Request $request)
    {
        $user = auth()->user();
        $codes = array_merge(...array_map('array_values', array_values(config('billing.residence_visit_codes'))));

        $rules = [
            'billing_name' => ['required', 'string', 'max:120'],
            'npi' => ['required', 'digits:10', function ($attr, $value, $fail) {
                if (! User::isValidNpi($value)) {
                    $fail('That NPI number is not valid. Check all 10 digits against your NPPES record.');
                }
            }],
            'taxonomy_code' => ['nullable', 'regex:/^[0-9A-Z]{9}X$/'],
            'tax_id' => ['nullable', 'regex:/^\d{2}-?\d{7}$/'],
            'billing_address' => ['required', 'string', 'max:160'],
            'billing_city' => ['required', 'string', 'max:80'],
            'billing_state' => ['required', 'alpha', 'size:2'],
            'billing_zip' => ['required', 'regex:/^\d{5}(-\d{4})?$/'],
        ];
        foreach ($codes as $code) {
            $rules["fees.{$code}"] = ['nullable', 'numeric', 'min:0', 'max:100000'];
        }

        $data = $request->validate($rules, [
            'taxonomy_code.regex' => 'A taxonomy code is 10 characters ending in X, for example 363LF0000X.',
            'tax_id.regex' => 'A Tax ID (EIN) is 9 numbers, for example 12-3456789.',
            'billing_zip.regex' => 'Use a 5-digit ZIP code (or ZIP+4).',
        ]);

        if (! $user->tax_id && empty($data['tax_id'])) {
            return back()->withInput()->withErrors(['tax_id' => 'Add your Tax ID (EIN). Insurers need it to pay you.']);
        }

        $fees = [];
        foreach ($codes as $code) {
            $value = $data['fees'][$code] ?? null;
            $fees[$code] = ($value === null || $value === '') ? null : round((float) $value, 2);
        }

        $update = [
            'billing_name' => $data['billing_name'],
            'npi' => $data['npi'],
            'taxonomy_code' => $data['taxonomy_code'] ?? null,
            'billing_address' => $data['billing_address'],
            'billing_city' => $data['billing_city'],
            'billing_state' => strtoupper($data['billing_state']),
            'billing_zip' => $data['billing_zip'],
            'fee_schedule' => $fees,
        ];
        // Only replace the Tax ID when a new one is typed (it is never shown in full).
        if (! empty($data['tax_id'])) {
            $update['tax_id'] = preg_replace('/\D/', '', $data['tax_id']);
        }

        $user->forceFill($update)->save();

        return redirect()->route('provider.billing.profile')->with('success', 'Billing profile saved.');
    }
}
