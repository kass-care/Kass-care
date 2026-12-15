@extends('layouts.app')

@section('content')
@include('pharmacy._style')
@php
    $rt = fn ($n, $p = null) => route($side . '.pharmacy.' . $n, $p ?? $order->id);
    $isProv = $side === 'provider';
    $s = $order->status;
    $atPharmacy = in_array($s, ['sent', 'received', 'filled', 'delivered', 'problem'], true);
    $canSend = $isProv
        ? ($order->signed_at && in_array($s, ['pending', 'sent', 'received', 'problem'], true))
        : ($order->route_to === 'pharmacy' && $order->order_type === 'refill' && in_array($s, ['pending', 'sent', 'received', 'problem'], true));
    $vias = config('pharmacy.sent_via');
    if ($isProv && $order->is_controlled) { unset($vias['email'], $vias['phone']); }
    if (! $isProv) { unset($vias['print'], $vias['erx']); }
    $canCancel = $order->isOpen() && ($isProv || $s === 'requested' || $order->route_to === 'pharmacy');
    $tz = config('app.local_timezone');
@endphp
<div class="kc-page rx" style="max-width:1180px">
    <div class="rx-band">
        <div>
            <div class="rx-eyebrow">{{ config('pharmacy.order_types.' . $order->order_type, 'Prescription') }} · <span class="rx-num" style="color:#8fb3d9">{{ $order->rxNumber() }}</span></div>
            <h1>{{ $order->medication_name }} {{ $order->dosage }}</h1>
            <p>{{ $order->client?->name }} · {{ $order->pharmacy_name ?: 'No pharmacy chosen yet' }} · started {{ ($order->prescribed_at ?? $order->created_at)->timezone($tz)->format('M j, Y') }}</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
            <a class="rx-btn rx-btn--ghost" style="background:transparent;color:#fff;border-color:#3d5a80" href="{{ route($side . '.pharmacy.index') }}">← All orders</a>
            <a class="rx-btn rx-btn--white" href="{{ $rt('pdf') }}">Print / PDF</a>
        </div>
    </div>

    @if(session('success'))<div class="rx-flash rx-flash--ok" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="rx-flash rx-flash--err" role="alert">{{ $errors->first() }}</div>@endif

    <div class="rx-card"><div class="rx-card-b">@include('pharmacy._steps')</div></div>

    <div class="rx-layout">
        <div>
            @if($s === 'problem' && $order->problem)
                <div class="rx-flash rx-flash--err" role="alert">The pharmacy reported: {{ config('pharmacy.problems.' . $order->problem) }}. See their message below. {{ $isProv ? 'Fix the prescription and send it again, or answer them.' : 'The provider has been told.' }}</div>
            @endif
            @if($order->closed_reason)
                <div class="rx-flash" style="background:#f1f4f8;border:1px solid #dbe4ee">{{ $s === 'declined' ? 'Declined' : 'Closed' }}: {{ $order->closed_reason }}</div>
            @endif

            <section class="rx-card" aria-labelledby="h-rx">
                <div class="rx-card-h"><h2 id="h-rx">Prescription</h2>
                    @if($isProv && in_array($s, ['requested', 'pending', 'problem'], true))<a class="rx-btn rx-btn--ghost rx-btn--sm" href="{{ $rt('edit') }}">{{ $s === 'requested' ? 'Review and sign' : 'Edit and sign again' }}</a>@endif
                </div>
                <div class="rx-card-b">@include('pharmacy._rx')
                    @if($order->request_note)
                        <div class="rx-note" style="margin-top:12px"><b>Request from the home:</b> {{ $order->request_note }}</div>
                    @endif
                </div>
            </section>

            <section class="rx-card" aria-labelledby="h-tl">
                <div class="rx-card-h"><h2 id="h-tl">Messages and history</h2><span class="rx-mute">The home, the provider and the pharmacy all see this</span></div>
                <div class="rx-card-b">
                    @include('pharmacy._timeline')
                    <form method="POST" action="{{ $rt('note') }}" style="margin-top:12px;display:flex;gap:8px;align-items:flex-end;flex-wrap:wrap">
                        @csrf
                        <div style="flex:1;min-width:220px"><label for="note" class="rx-mute" style="font-weight:800">Write a message</label>
                            <textarea id="note" name="note" class="rx-input" rows="2" maxlength="2000" required placeholder="{{ $isProv ? 'e.g. Please substitute the generic.' : 'e.g. Can you deliver before Friday?' }}"></textarea></div>
                        <button class="rx-btn rx-btn--navy" type="submit">Send message</button>
                    </form>
                </div>
            </section>
        </div>

        <aside>
            {{-- What to do next --}}
            @if($isProv && $s === 'requested')
                <section class="rx-card"><div class="rx-card-h"><h2>Your decision</h2></div><div class="rx-card-b">
                    <p style="margin-top:0">The home asked for this. Check it, then sign it to send to the pharmacy.</p>
                    <a class="rx-btn rx-btn--primary" href="{{ $rt('edit') }}" style="width:100%;justify-content:center;box-sizing:border-box">Review and sign</a>
                    <form method="POST" action="{{ $rt('decline') }}" style="margin-top:12px">@csrf
                        <label class="rx-mute" for="reason-d" style="font-weight:800">Or decline, with the reason</label>
                        <input id="reason-d" name="reason" class="rx-input" required maxlength="500" placeholder="e.g. Stop this medicine instead">
                        <button class="rx-btn rx-btn--danger rx-btn--sm" style="margin-top:6px" type="submit">Decline request</button>
                    </form>
                </div></section>
            @elseif(! $isProv && $s === 'requested')
                <section class="rx-card"><div class="rx-card-h"><h2>Next step</h2></div><div class="rx-card-b"><p style="margin:0">Waiting for {{ $order->provider?->name ?? 'the provider' }} to review and sign. You will get a notice when it moves.</p></div></section>
            @endif

            @if($canSend)
                <section class="rx-card" aria-labelledby="h-send"><div class="rx-card-h"><h2 id="h-send">{{ $order->sent_at ? 'Send again' : 'Send to the pharmacy' }}</h2></div><div class="rx-card-b">
                    <form method="POST" action="{{ $rt('send') }}">@csrf
                        <div class="rx-field"><label for="ph">Pharmacy</label>
                            <select id="ph" name="pharmacy_id" class="rx-input">
                                <option value="">{{ $order->pharmacy_name ?: 'Choose…' }} {{ $order->pharmacy_email ? '(' . $order->pharmacy_email . ')' : '' }}</option>
                                @foreach($pharmacies as $p)<option value="{{ $p->id }}" @selected($order->pharmacy_id === $p->id)>{{ $p->name }}{{ $p->is_default ? ' ★' : '' }}</option>@endforeach
                            </select>
                            @unless($isProv)<a class="rx-mute" href="{{ route('facility.pharmacies.index') }}">Edit our pharmacy list</a>@endunless
                        </div>
                        <div class="rx-field"><label for="via">How</label>
                            <select id="via" name="via" class="rx-input">@foreach($vias as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                        @if($order->is_controlled && $isProv)<p class="rx-mute" style="margin-top:0">Controlled medicine: send it with your EPCS e-prescribing system, or print and sign it. It is not emailed.</p>@endif
                        <div class="rx-field"><label for="sn">Note (optional)</label><input id="sn" name="note" class="rx-input" maxlength="500"></div>
                        <button class="rx-btn rx-btn--primary" type="submit" style="width:100%;justify-content:center">{{ $order->sent_at ? 'Send again' : 'Send' }}</button>
                    </form>
                </div></section>
            @endif

            @if(! $isProv && $atPharmacy && $s !== 'problem')
                <section class="rx-card" aria-labelledby="h-recv" style="border-color:#a9dbd2"><div class="rx-card-h" style="background:#e6f5f2"><h2 id="h-recv">Check it in at the home</h2></div><div class="rx-card-b">
                    <form method="POST" action="{{ $rt('receive') }}">@csrf
                        @if($order->order_type !== 'discontinue')
                            <div class="rx-field"><label for="qty">How many tablets or doses arrived?</label><input id="qty" type="number" name="quantity" min="0" max="100000" class="rx-input" value="{{ $order->quantity }}" required></div>
                        @endif
                        @if(! $order->medication_id && in_array($order->order_type, ['new', 'change'], true) && ! $order->is_prn)
                            <fieldset class="rx-field" style="border:0;padding:0;margin:0 0 12px"><legend style="font-size:13px;font-weight:800;color:#13315c;margin-bottom:4px">Give it on the eMAR at</legend>
                                @foreach(['Morning', 'Noon', 'Evening', 'Bedtime'] as $t)<label class="rx-check" style="display:inline-flex;margin-right:12px"><input type="checkbox" name="emar_times[]" value="{{ $t }}" @checked($t === 'Morning')> {{ $t }}</label>@endforeach
                            </fieldset>
                        @endif
                        <div class="rx-field"><label for="rn">Note (optional)</label><input id="rn" name="note" class="rx-input" maxlength="500" placeholder="e.g. Blister pack, 30 tablets"></div>
                        <button class="rx-btn rx-btn--primary" type="submit" style="width:100%;justify-content:center">Received — add to stock{{ ! $order->medication_id && in_array($order->order_type, ['new', 'change'], true) ? ' and eMAR' : '' }}</button>
                    </form>
                </div></section>
            @endif

            <section class="rx-card" aria-labelledby="h-ph"><div class="rx-card-h"><h2 id="h-ph">Pharmacy</h2></div><div class="rx-card-b">
                <b>{{ $order->pharmacy_name ?: 'Not chosen yet' }}</b>
                @if($order->pharmacy_phone)<div>Phone: <a href="tel:{{ preg_replace('/[^0-9+]/', '', $order->pharmacy_phone) }}">{{ $order->pharmacy_phone }}</a></div>@endif
                @if($order->pharmacy_fax)<div>Fax: {{ $order->pharmacy_fax }}</div>@endif
                @if($order->pharmacy_email)<div class="rx-mute">{{ $order->pharmacy_email }}</div>@endif
                @if($order->sent_at)<div class="rx-mute" style="margin-top:6px">Sent {{ $order->sent_at->timezone($tz)->format('M j, g:i A') }} · {{ config('pharmacy.sent_via.' . $order->sent_via, $order->sent_via) }}</div>@endif
                @if($order->pharmacy_seen_at)<div class="rx-mute">Opened by the pharmacy {{ $order->pharmacy_seen_at->timezone($tz)->format('M j, g:i A') }}</div>@endif
                @if($link)
                    <div style="margin-top:10px"><label for="plink" class="rx-mute" style="font-weight:800">Pharmacy's secure link (works until {{ $order->token_expires_at->timezone($tz)->format('M j') }})</label>
                        <div style="display:flex;gap:6px"><input id="plink" class="rx-input" style="font-size:12px" readonly value="{{ $link }}" onclick="this.select()">
                        <button type="button" class="rx-btn rx-btn--ghost rx-btn--sm" onclick="navigator.clipboard&&navigator.clipboard.writeText(document.getElementById('plink').value);this.textContent='Copied'">Copy</button></div>
                        <p class="rx-mute" style="margin:4px 0 0">If you fax or phone the order, give the pharmacy this link so they can answer here.</p>
                    </div>
                @endif
            </div></section>

            @if($canCancel)
                <details class="rx-card"><summary class="rx-card-h" style="cursor:pointer"><h2>Cancel this order</h2></summary><div class="rx-card-b">
                    <form method="POST" action="{{ $rt('cancel') }}">@csrf
                        <input name="reason" class="rx-input" required maxlength="500" placeholder="Why?" aria-label="Reason for cancelling">
                        <button class="rx-btn rx-btn--danger rx-btn--sm" style="margin-top:6px" type="submit">Cancel order</button>
                    </form>
                </div></details>
            @endif
        </aside>
    </div>
</div>
@endsection
