@extends('layouts.app')

@section('content')
<div class="kc-page">
    <div class="kc-page-head">
        <div>
            <h1>Online payments</h1>
            <p class="kc-hint">Let families pay your invoices by card or bank account. KassCare uses Stripe, a payment company used by millions of businesses.</p>
        </div>
        <a class="kc-btn kc-btn--ghost" href="{{ route('facility.invoices.index') }}">Back to invoices</a>
    </div>

    <div class="kc-card" style="padding:24px;max-width:720px">
        @if($facility->stripe_connect_ready)
            <p style="font-size:18px;font-weight:800;color:var(--kc-teal-deep);margin-top:0">✓ Your home can take online payments.</p>
            <p>Families see a "Pay securely online" button on every invoice you send. Payments go straight to your Stripe account, and Stripe sends them to your bank, usually within 2 business days.</p>
            <a class="kc-btn kc-btn--primary" href="{{ route('facility.invoices.stripe') }}">Open my Stripe account</a>
        @else
            <h2 style="font-size:20px;margin-top:0">How it works</h2>
            <ol style="line-height:1.8">
                <li>Press the button below. Stripe opens and asks about your home and the bank account you want paid into. It takes about 10 minutes.</li>
                <li>Come back to KassCare. That's it — every invoice you send gets a pay button.</li>
                <li>Families pay by card or bank account. The money goes to <b>your</b> bank, not to KassCare.</li>
            </ol>
            <p class="kc-hint">Stripe's standard fees apply and come out of each payment (about 2.9% + 30¢ for cards, 0.8% up to $5 for bank payments). KassCare adds no fee.</p>
            @if($facility->stripe_connect_id)
                <p class="kc-hint"><b>You started the sign-up but Stripe still needs a few details.</b></p>
            @endif
            <a class="kc-btn kc-btn--primary" href="{{ route('facility.invoices.connect') }}">{{ $facility->stripe_connect_id ? 'Finish Stripe sign-up' : 'Set up online payments' }}</a>
        @endif
    </div>
</div>
@endsection
