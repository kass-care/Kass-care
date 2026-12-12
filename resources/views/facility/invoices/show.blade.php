@extends('layouts.app')

@section('content')
@php $m = fn ($c) => \App\Models\Invoice::money((int) $c); $open = ! in_array($invoice->status, ['paid', 'void'], true); @endphp
<div class="kc-page">
    <div class="kc-page-head">
        <div>
            <h1>Invoice {{ $invoice->number }}
                <span class="kc-pill kc-pill--{{ ['paid' => 'completed', 'sent' => $invoice->isOverdue() ? 'missed' : 'scheduled', 'void' => 'cancelled'][$invoice->status] ?? 'none' }}" style="vertical-align:middle;font-size:14px">{{ $invoice->displayStatus() }}</span>
            </h1>
            <p class="kc-hint">
                @if($invoice->status === 'draft') Draft — the family has not seen it yet.
                @elseif($invoice->sent_at) Emailed to {{ $invoice->bill_to_email }} on {{ $invoice->sent_at->timezone(config('app.local_timezone'))->format('M j, g:i A') }}.
                @endif
                @if($invoice->paid_at) Paid {{ $invoice->paid_at->timezone(config('app.local_timezone'))->format('M j, Y') }}{{ $invoice->paid_method ? ' by ' . strtolower(\App\Models\Invoice::METHODS[$invoice->paid_method] ?? $invoice->paid_method) : '' }}.@endif
            </p>
        </div>
        <a class="kc-btn kc-btn--ghost" href="{{ route('facility.invoices.index') }}">All invoices</a>
    </div>

    @if($errors->any())<div class="kc-flash kc-flash--err" role="alert" style="margin-bottom:14px">{{ $errors->first() }}</div>@endif

    <div class="kc-grid kc-grid--2-1">
        <div class="kc-card" style="padding:28px">@include('invoices._body')</div>

        <div>
            @if($open)
                <div class="kc-card" style="padding:20px;margin-bottom:16px">
                    <h2 style="font-size:18px;margin:0 0 10px">{{ $invoice->status === 'draft' ? 'Send to the family' : 'Send again' }}</h2>
                    <form method="POST" action="{{ route('facility.invoices.send', $invoice) }}">@csrf
                        <button class="kc-btn kc-btn--primary kc-btn--block" type="submit" @disabled(! $invoice->bill_to_email)>Email invoice{{ $invoice->bill_to_email ? ' to ' . $invoice->bill_to_email : '' }}</button>
                    </form>
                    @unless($invoice->bill_to_email)<p class="kc-hint">Add the family's email first.</p>@endunless
                    @if(! $invoice->amount_paid_cents)
                        <a class="kc-btn kc-btn--ghost kc-btn--block" style="margin-top:8px" href="{{ route('facility.invoices.edit', $invoice) }}">Edit</a>
                    @endif
                    @if($invoice->status !== 'draft')
                        <p class="kc-hint" style="margin-bottom:0">Family payment link:<br><a href="{{ $invoice->payUrl() }}" target="_blank" rel="noopener" style="word-break:break-all">{{ $invoice->payUrl() }}</a></p>
                    @endif
                </div>

                <div class="kc-card" style="padding:20px;margin-bottom:16px">
                    <h2 style="font-size:18px;margin:0 0 10px">Record a payment</h2>
                    <p class="kc-hint" style="margin-top:0">For cash, a check, or money paid another way. Online payments are recorded for you.</p>
                    <form method="POST" action="{{ route('facility.invoices.paid', $invoice) }}">@csrf
                        <div class="kc-field"><label for="method">How they paid</label>
                            <select id="method" name="method" class="kc-input">
                                @foreach(['check' => 'Check', 'cash' => 'Cash', 'bank' => 'Bank transfer', 'card' => 'Card', 'other' => 'Other'] as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
                            </select></div>
                        <div class="kc-field"><label for="amount">Amount (leave empty for the full {{ $m($invoice->balanceCents()) }})</label>
                            <input id="amount" type="number" step="0.01" min="0.01" name="amount" class="kc-input"></div>
                        <div class="kc-field"><label for="reference">Check number or note (optional)</label>
                            <input id="reference" name="reference" class="kc-input" maxlength="120"></div>
                        <button class="kc-btn kc-btn--ghost kc-btn--block" type="submit">Save payment</button>
                    </form>
                </div>

                @if(! $invoice->amount_paid_cents)
                    <form method="POST" action="{{ route('facility.invoices.void', $invoice) }}" onsubmit="return confirm('Void this invoice? The family will see it is cancelled.')">@csrf
                        <button class="kc-btn kc-btn--ghost kc-btn--sm" type="submit" style="color:#9a2c1b">Void invoice</button>
                    </form>
                @endif
            @else
                <div class="kc-card" style="padding:20px">
                    <a class="kc-btn kc-btn--ghost kc-btn--block" href="{{ route('invoices.public.pdf', $invoice->public_token) }}">Download PDF</a>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
