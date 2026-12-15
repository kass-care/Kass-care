<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $order->rxNumber() }} · KassCare pharmacy order</title>
    <link rel="stylesheet" href="{{ asset('css/kasscare-theme.css') }}?v=20261215a">
    @include('pharmacy._style')
    <style> body { background:#f3f6fa; margin:0; font-family:Inter,system-ui,sans-serif; } .wrap { max-width:1060px; margin:0 auto; padding:18px; } </style>
</head>
<body>
<main class="wrap rx">
    <div class="rx-band">
        <div>
            <div class="rx-eyebrow">Secure pharmacy order · <span class="rx-num" style="color:#8fb3d9">{{ $order->rxNumber() }}</span></div>
            <h1>{{ $order->medication_name }} {{ $order->dosage }}</h1>
            <p>From {{ $facility?->name ?? 'a care home' }}{{ $facility?->phone ? ' · ' . $facility->phone : '' }}{{ $facility?->address ? ' · ' . $facility->address : '' }}</p>
        </div>
        <a class="rx-btn rx-btn--white" href="{{ route('pharmacy.portal.pdf', $token) }}">Print / PDF</a>
    </div>

    @if(session('success'))<div class="rx-flash rx-flash--ok" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="rx-flash rx-flash--err" role="alert">{{ $errors->first() }}</div>@endif
    @if(in_array($order->status, ['cancelled', 'declined'], true))<div class="rx-flash rx-flash--err" role="alert">This order was cancelled{{ $order->closed_reason ? ': ' . $order->closed_reason : '' }}. Please do not fill it.</div>@endif
    @if($order->status === 'completed')<div class="rx-flash rx-flash--ok">The home has received this medicine. Thank you.</div>@endif

    <div class="rx-card"><div class="rx-card-b">@include('pharmacy._steps')</div></div>

    <div class="rx-layout rx-layout--actions-first">
        <div>
            <section class="rx-card"><div class="rx-card-h"><h2>Prescription</h2></div><div class="rx-card-b">
                @include('pharmacy._rx')
                @if($order->order_type === 'refill' && ! $order->signed_at)
                    <p class="rx-note" style="margin-top:12px">This is a <b>refill request from the home</b> for a current prescription. If no refills remain, please contact the prescriber{{ $order->provider ? ' (' . $order->provider->name . ')' : '' }} or choose "No refills left" below.</p>
                @endif
                @if($order->is_controlled && $order->signed_at)
                    <p class="rx-note" style="margin-top:12px">Controlled medicine: dispense only against a valid EPCS e-prescription or signed paper prescription, as your state requires.</p>
                @endif
                @if($order->request_note)<div class="rx-note" style="margin-top:12px"><b>Note:</b> {{ $order->request_note }}</div>@endif
            </div></section>
            <section class="rx-card"><div class="rx-card-h"><h2>Messages and history</h2></div><div class="rx-card-b">@include('pharmacy._timeline')</div></section>
        </div>

        <aside>
            @if(in_array($order->status, ['sent', 'received', 'problem', 'filled', 'delivered'], true))
            <section class="rx-card" style="border-color:#c4b5fd"><div class="rx-card-h" style="background:#f5f3ff"><h2>Update the home</h2></div><div class="rx-card-b">
                <form method="POST" action="{{ route('pharmacy.portal.act', $token) }}">@csrf
                    <div class="rx-field"><label for="who">Your name *</label><input id="who" name="pharmacist" class="rx-input" required maxlength="120" value="{{ old('pharmacist') }}" placeholder="e.g. Sam Lee, PharmD"></div>
                    <div style="display:grid;gap:8px">
                        @if($order->status === 'sent')<button class="rx-btn rx-btn--navy" name="action" value="received" type="submit">✓ We received it — working on it</button>@endif
                        @if(in_array($order->status, ['sent', 'received', 'problem'], true))<button class="rx-btn rx-btn--primary" name="action" value="filled" type="submit">✓ Filled — ready</button>@endif
                        @if(in_array($order->status, ['sent', 'received', 'problem', 'filled'], true))<button class="rx-btn rx-btn--primary" name="action" value="delivered" type="submit">🚚 Delivered to the home</button>@endif
                    </div>
                    <div class="rx-field" style="margin-top:14px"><label for="pr">Or report a problem</label>
                        <select id="pr" name="problem" class="rx-input"><option value="">Choose…</option>@foreach(config('pharmacy.problems') as $k => $l)<option value="{{ $k }}" @selected(old('problem') === $k)>{{ $l }}</option>@endforeach</select></div>
                    <div class="rx-field"><label for="nt">Message (optional for buttons, needed for "Send message")</label><textarea id="nt" name="note" class="rx-input" rows="3" maxlength="2000">{{ old('note') }}</textarea></div>
                    <div style="display:flex;gap:8px;flex-wrap:wrap">
                        <button class="rx-btn rx-btn--danger rx-btn--sm" name="action" value="problem" type="submit">Report problem</button>
                        <button class="rx-btn rx-btn--ghost rx-btn--sm" name="action" value="note" type="submit">Send message</button>
                    </div>
                </form>
            </div></section>
            @endif
            <section class="rx-card"><div class="rx-card-h"><h2>Deliver to</h2></div><div class="rx-card-b">
                <b>{{ $facility?->name }}</b>
                @if($facility?->address)<div>{{ $facility->address }}</div>@endif
                @if($facility?->phone)<div>Phone: <a href="tel:{{ preg_replace('/[^0-9+]/', '', $facility->phone) }}">{{ $facility->phone }}</a></div>@endif
                @if($order->provider)<div style="margin-top:8px" class="rx-mute">Prescriber: {{ $order->provider->name }}{{ $order->provider->npi ? ' · NPI ' . $order->provider->npi : '' }}{{ $order->provider->phone ? ' · ' . $order->provider->phone : '' }}</div>@endif
            </div></section>
            <p class="rx-mute">This page contains protected health information. It is for {{ $order->pharmacy_name ?: 'the receiving pharmacy' }} only. The link stops working on {{ $order->token_expires_at->timezone(config('app.local_timezone'))->format('M j, Y') }}.</p>
        </aside>
    </div>
</main>
</body>
</html>
