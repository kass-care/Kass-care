@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-slate-50 py-10">
    <div class="max-w-6xl mx-auto px-4">

        <div class="mb-8 rounded-3xl bg-gradient-to-r from-indigo-900 via-blue-800 to-slate-900 p-8 text-white shadow">
            <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                <div>
                    <p class="text-xs uppercase tracking-[0.35em] text-indigo-200 font-bold">KASS CARE CLAIM DETAIL</p>
                    <h1 class="mt-2 text-3xl font-black">{{ $claim->claim_number }}</h1>
                    <p class="mt-2 text-indigo-100">Clearinghouse-ready claim record.</p>
                </div>

                <a href="{{ route('provider.claims.index') }}"
                   class="rounded-2xl bg-white px-5 py-3 text-sm font-bold text-indigo-900">
                    Back to Claims
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="mb-6 rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4 text-rose-800">
                {{ session('error') }}
            </div>
        @endif

        @php
            $badge = match($claim->status) {
                'draft' => 'bg-slate-100 text-slate-700',
                'submitted' => 'bg-amber-100 text-amber-800',
                'paid' => 'bg-emerald-100 text-emerald-800',
                'denied' => 'bg-rose-100 text-rose-800',
                default => 'bg-slate-100 text-slate-700',
            };
        @endphp

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            <div class="lg:col-span-2 rounded-3xl border border-slate-200 bg-white p-7 shadow">
                <div class="flex items-center justify-between border-b border-slate-200 pb-5">
                    <div>
                        <h2 class="text-2xl font-black text-slate-900">Claim Summary</h2>
                        <p class="mt-1 text-sm text-slate-500">Client, visit, coding, and claim amount.</p>
                    </div>

                    <span class="rounded-full px-4 py-2 text-xs font-black uppercase {{ $badge }}">
                        {{ $claim->status }}
                    </span>
                </div>

                <div class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div class="rounded-2xl bg-slate-50 p-5">
                        <p class="text-xs uppercase tracking-widest text-slate-400 font-bold">Client</p>
                        <p class="mt-2 text-xl font-black text-slate-900">{{ $claim->client?->name ?? 'N/A' }}</p>
                    </div>

                    <div class="rounded-2xl bg-slate-50 p-5">
                        <p class="text-xs uppercase tracking-widest text-slate-400 font-bold">Visit</p>
                        <p class="mt-2 text-xl font-black text-slate-900">#{{ $claim->visit_id ?? 'N/A' }}</p>
                    </div>

                    <div class="rounded-2xl bg-slate-50 p-5">
                        <p class="text-xs uppercase tracking-widest text-slate-400 font-bold">{{ $claim->status === 'paid' ? 'Paid' : 'Billed' }}</p>
                        <p class="mt-2 text-xl font-black text-emerald-600">
                            @if($claim->status === 'paid' && $claim->paid_amount !== null)
                                ${{ number_format((float) $claim->paid_amount, 2) }}
                                <span style="display:block;font-size:13px;font-weight:600;color:#5b6f72">of ${{ number_format((float) $claim->billed_amount, 2) }} billed{{ $claim->payment_date ? ' · ' . $claim->payment_date->format('M j, Y') : '' }}</span>
                            @else
                                {{ $claim->billed_amount ? '$' . number_format((float) $claim->billed_amount, 2) : 'Set fee' }}
                            @endif
                        </p>
                    </div>

                    <div class="rounded-2xl bg-slate-50 p-5">
                        <p class="text-xs uppercase tracking-widest text-slate-400 font-bold">Clearinghouse ID</p>
                        <p class="mt-2 text-sm font-black text-slate-900 break-all">{{ $claim->external_id ?? 'Not submitted yet' }}</p>
                    </div>
                </div>

                <div class="mt-6 rounded-2xl border border-slate-200 p-5">
                    <p class="text-xs uppercase tracking-widest text-slate-400 font-bold">Coding</p>
                    <div class="mt-4 grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <p class="text-sm text-slate-500">ICD Codes</p>
                            <p class="font-bold text-slate-900">{{ implode(', ', $claim->icd_codes ?? []) ?: 'N/A' }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-slate-500">CPT Code</p>
                            <p class="font-bold text-slate-900">{{ $claim->cpt_code ?? 'N/A' }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-slate-500">POS</p>
                            <p class="font-bold text-slate-900">{{ $claim->pos_code ?? 'N/A' }}</p>
                        </div>
                    </div>
                </div>

                <div class="mt-6 rounded-2xl border border-slate-200 p-5">
                    <p class="text-xs uppercase tracking-widest text-slate-400 font-bold">Billing Notes</p>
                    <p class="mt-3 text-sm leading-6 text-slate-700">{{ $claim->billing_notes ?? 'No billing notes available.' }}</p>
                </div>
            </div>

            <div class="space-y-6">
                @if($testMode ?? true)
                    <div class="kc-callout" style="padding:16px">
                        <strong>Test mode</strong>
                        <p class="kc-list-sub" style="margin:4px 0 0">Sending marks this claim as TEST. It does not go to insurance yet. {{ $whyNotLive ?? '' }}</p>
                    </div>
                @endif

                @if($claim->clearinghouse_status || $claim->clearinghouse_message)
                    <div class="kc-card" style="padding:20px">
                        <h3 style="margin:0 0 6px;font-size:19px;font-weight:800;color:var(--kc-ink)">Clearinghouse</h3>
                        <p style="margin:0;font-weight:700">{{ ['sent' => 'Sent, waiting for an answer', 'accepted' => 'Accepted and passed to the insurer', 'rejected' => 'Rejected, fix and resend', 'paid' => 'Paid', 'denied' => 'Denied by the insurer'][$claim->clearinghouse_status] ?? ucfirst((string) $claim->clearinghouse_status) }}</p>
                        @if($claim->clearinghouse_message)<p class="kc-list-sub">{{ $claim->clearinghouse_message }}</p>@endif
                        @if($claim->payer_claim_number)<p class="kc-list-sub">Insurer's claim number: {{ $claim->payer_claim_number }}</p>@endif
                    </div>
                @endif

                <div class="rounded-3xl border {{ empty($healthProblems) ? 'border-emerald-200' : 'border-rose-200' }} bg-white p-7 shadow">
                    <h3 class="text-xl font-black text-slate-900">Claim Health Check</h3>
                    @if(empty($healthProblems))
                        <p class="mt-3 text-sm font-bold text-emerald-700">Ready to send. No problems found.</p>
                    @else
                        <p class="mt-2 text-sm text-slate-600">Fix these before sending, so the claim is not rejected:</p>
                        <ul class="mt-3 space-y-2 text-sm text-rose-800">
                            @foreach($healthProblems as $problem)
                                <li>• {{ $problem }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                @if($claim->status === 'denied' && ($claim->denial_reason || $claim->payer_message))
                    <div class="rounded-3xl border border-rose-200 bg-rose-50 p-7 shadow">
                        <h3 class="text-xl font-black text-rose-900">Why it was denied</h3>
                        @if($claim->denial_reason)
                            <p class="mt-2 font-bold text-rose-900">{{ $claim->denial_reason }}</p>
                        @endif
                        @if($claim->payer_message)
                            <p class="mt-2 text-sm text-rose-800">{{ $claim->payer_message }}</p>
                        @endif
                    </div>
                @endif

                <div class="kc-card" style="padding:20px">
                    <h3 style="margin:0 0 8px;font-size:19px;font-weight:800;color:var(--kc-ink)">Insurance billed</h3>
                    @if($claim->patient_insurance_id)
                        <p style="margin:0;font-weight:700">{{ $claim->payer_name }}</p>
                        <p class="kc-list-sub">Member ID {{ $claim->member_id ?: 'missing' }}</p>
                    @else
                        <p class="kc-list-sub" style="margin:0 0 8px">No insurance attached.</p>
                    @endif
                    @if($claim->status === 'draft' && $insurances->isNotEmpty())
                        <form method="POST" action="{{ route('provider.claims.attachInsurance', $claim->id) }}" class="kc-form" style="margin-top:10px">
                            @csrf
                            <label for="patient_insurance_id" class="kc-sr">Insurance</label>
                            <select id="patient_insurance_id" name="patient_insurance_id" class="kc-input">
                                @foreach($insurances as $ins)
                                    <option value="{{ $ins->id }}" @selected($ins->id === $claim->patient_insurance_id)>{{ ucfirst($ins->priority) }}: {{ $ins->payer_name }} ({{ $ins->member_id }})</option>
                                @endforeach
                            </select>
                            <button type="submit" class="kc-btn kc-btn--ghost kc-btn--sm" style="margin-top:8px">{{ $claim->patient_insurance_id ? 'Change insurance' : 'Attach insurance' }}</button>
                        </form>
                    @endif
                    @if($claim->client_id)
                        <a class="kc-btn kc-btn--ghost kc-btn--sm" style="margin-top:8px" href="{{ route('provider.insurance.index', $claim->client_id) }}">Patient's insurance</a>
                    @endif
                    @if(empty($healthProblems) && Route::has('provider.claims.download837'))
                        <a class="kc-btn kc-btn--ghost kc-btn--sm" style="margin-top:8px" href="{{ route('provider.claims.download837', $claim->id) }}">Download claim file (837P)</a>
                        <p style="margin:6px 0 0;font-size:12px;color:#b42318;font-weight:700">For checking only. Do not upload this file to your real Claim.MD account: Claim.MD says the "test" flag inside the file does not stop it from reaching the payer. Use a Claim.MD test account for tests.</p>
                    @endif
                </div>

                <div class="rounded-3xl border border-slate-200 bg-white p-7 shadow">
                    <h3 class="text-xl font-black text-slate-900">Actions</h3>

                    <div class="mt-5 space-y-3">
                        @if(auth()->user()->role === 'super_admin' || auth()->user()->plan === 'provider_pro')
                            @if($claim->status === 'draft')
                                <form method="POST" action="{{ route('provider.claims.submit', $claim->id) }}">
                                    @csrf
                                    <button type="submit" @disabled(!empty($healthProblems))
                                            class="w-full rounded-2xl bg-indigo-600 px-4 py-3 font-bold text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:bg-slate-300">
                                        {{ ($testMode ?? true) ? 'Send Claim (Test)' : 'Send Claim' }}
                                    </button>
                                </form>
                            @elseif($claim->status === 'submitted')
                                <p class="text-sm font-bold text-slate-700">Record the payer's answer:</p>
                                <form method="POST" action="{{ route('provider.claims.markPaid', $claim->id) }}" class="kc-form" style="border:1px solid var(--kc-line);border-radius:16px;padding:12px">
                                    @csrf
                                    <p style="margin:0 0 6px;font-weight:700">Paid: record the payment</p>
                                    <div class="kc-field">
                                        <label for="paid_amount">Amount the insurer paid</label>
                                        <input id="paid_amount" name="paid_amount" class="kc-input" inputmode="decimal" required value="{{ old('paid_amount') }}" placeholder="0.00">
                                        @error('paid_amount')<p class="kc-field-error">{{ $message }}</p>@enderror
                                    </div>
                                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
                                        <div class="kc-field">
                                            <label for="adjustment_amount">Written off</label>
                                            <input id="adjustment_amount" name="adjustment_amount" class="kc-input" inputmode="decimal" value="{{ old('adjustment_amount') }}" placeholder="0.00">
                                        </div>
                                        <div class="kc-field">
                                            <label for="patient_responsibility">Patient owes</label>
                                            <input id="patient_responsibility" name="patient_responsibility" class="kc-input" inputmode="decimal" value="{{ old('patient_responsibility') }}" placeholder="0.00">
                                        </div>
                                    </div>
                                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
                                        <div class="kc-field">
                                            <label for="payment_date">Date paid</label>
                                            <input id="payment_date" name="payment_date" type="date" class="kc-input" required value="{{ old('payment_date', now(config('app.local_timezone'))->toDateString()) }}">
                                            @error('payment_date')<p class="kc-field-error">{{ $message }}</p>@enderror
                                        </div>
                                        <div class="kc-field">
                                            <label for="payment_reference">Check / EFT number</label>
                                            <input id="payment_reference" name="payment_reference" class="kc-input" maxlength="80" value="{{ old('payment_reference') }}">
                                        </div>
                                    </div>
                                    <button type="submit" class="kc-btn kc-btn--primary kc-btn--block">Record payment</button>
                                </form>
                                <form method="POST" action="{{ route('provider.claims.markDenied', $claim->id) }}" class="space-y-2 rounded-2xl border border-rose-200 p-3">
                                    @csrf
                                    <label for="denial_reason" class="block text-xs font-bold text-slate-600">Denial reason</label>
                                    <input type="text" id="denial_reason" name="denial_reason" maxlength="255"
                                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                                           placeholder="Example: Coverage inactive">
                                    <label for="payer_message" class="block text-xs font-bold text-slate-600">Payer's message (optional)</label>
                                    <textarea id="payer_message" name="payer_message" rows="2" maxlength="2000"
                                              class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></textarea>
                                    <button type="submit" class="w-full rounded-2xl bg-rose-600 px-4 py-3 font-bold text-white hover:bg-rose-700">
                                        Denied
                                    </button>
                                </form>
                            @elseif($claim->status === 'denied')
                                <form method="POST" action="{{ route('provider.claims.reopen', $claim->id) }}">
                                    @csrf
                                    <button type="submit" class="kc-btn kc-btn--primary kc-btn--block">Fix &amp; resend</button>
                                    <p class="kc-hint" style="margin-top:6px">Reopens this claim as a draft so you can correct it and send it again.@if($claim->resubmission_count) Sent again {{ $claim->resubmission_count }} {{ \Illuminate\Support\Str::plural('time', $claim->resubmission_count) }} so far.@endif</p>
                                </form>
                            @else
                                <div class="rounded-2xl bg-slate-100 px-4 py-3 text-center text-sm font-bold text-slate-600">
                                    Claim paid
                                    @if($claim->payment_reference)<span style="display:block;font-weight:400">Ref {{ $claim->payment_reference }}</span>@endif
                                </div>
                            @endif
                        @else
                            <div class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                                Upgrade to <strong>Provider Pro</strong> to submit and manage revenue.
                            </div>
                        @endif
                    </div>
                </div>

                <div class="rounded-3xl border border-slate-200 bg-white p-7 shadow">
                    <h3 class="text-xl font-black text-slate-900">Claim Timeline</h3>

                    <div class="mt-5 space-y-4 text-sm">
                        <div class="flex gap-3">
                            <div class="mt-1 h-3 w-3 rounded-full bg-slate-500"></div>
                            <div>
                                <p class="font-bold text-slate-900">Draft Created</p>
                                <p class="text-slate-500">{{ $claim->created_at?->format('M d, Y H:i') ?? 'N/A' }}</p>
                            </div>
                        </div>

                        <div class="flex gap-3">
                            <div class="mt-1 h-3 w-3 rounded-full {{ $claim->submitted_at ? 'bg-indigo-600' : 'bg-slate-300' }}"></div>
                            <div>
                                <p class="font-bold text-slate-900">Submitted</p>
                                <p class="text-slate-500">{{ $claim->submitted_at?->format('M d, Y H:i') ?? 'Pending' }}</p>
                            </div>
                        </div>

                        <div class="flex gap-3">
                            <div class="mt-1 h-3 w-3 rounded-full {{ $claim->paid_at ? 'bg-emerald-600' : ($claim->denied_at ? 'bg-rose-600' : 'bg-slate-300') }}"></div>
                            <div>
                                <p class="font-bold text-slate-900">Final Decision</p>
                                <p class="text-slate-500">
                                    @if($claim->paid_at)
                                        Paid {{ $claim->paid_at->format('M d, Y H:i') }}
                                    @elseif($claim->denied_at)
                                        Denied {{ $claim->denied_at->format('M d, Y H:i') }}
                                    @else
                                        Pending
                                    @endif
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
@endsection
