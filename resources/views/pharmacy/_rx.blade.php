{{-- The prescription itself. Needs $order. --}}
@php $c = $order->client; @endphp
@if($order->allergies)
    <div class="rx-allergy">⚠ Allergies: {{ $order->allergies }}</div>
@endif
<div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-start">
    <div>
        <div class="rx-drug">{{ $order->medication_name }} @if($order->dosage)<span style="font-weight:600">{{ $order->dosage }}</span>@endif</div>
        <div style="margin-top:4px;display:flex;gap:6px;flex-wrap:wrap">
            <span class="rx-tag">{{ config('pharmacy.order_types.' . $order->order_type, 'Prescription') }}</span>
            @if($order->is_controlled)<span class="rx-tag rx-tag--red">Controlled</span>@endif
            @if($order->is_prn)<span class="rx-tag">As needed (PRN)</span>@endif
            @if($order->dispense_as_written)<span class="rx-tag">Dispense as written</span>@endif
        </div>
    </div>
    <span class="rx-chip rx-chip--{{ $order->statusTone() }}">{{ $order->statusLabel() }}</span>
</div>
@if($order->instructions || $order->frequency)
    <div class="rx-sig"><small class="rx-eyebrow" style="color:#13315c">Sig — directions</small><div style="font-size:15px;font-weight:600;margin-top:2px">{{ collect([$order->route, $order->frequency, $order->instructions])->filter()->implode(' · ') }}</div></div>
@endif
<div class="rx-grid" style="margin-top:12px">
    <div><small>Resident</small><b>{{ $c?->name ?? '—' }}</b></div>
    <div><small>Date of birth</small><b>{{ $c?->date_of_birth ? \Illuminate\Support\Carbon::parse($c->date_of_birth)->format('m/d/Y') : '—' }}</b></div>
    <div><small>Quantity</small><b>{{ $order->quantity ?? '—' }}</b></div>
    <div><small>Days supply</small><b>{{ $order->days_supply ?? '—' }}</b></div>
    <div><small>Refills</small><b>{{ $order->refills ?? 0 }}</b></div>
    <div><small>For (reason)</small><b>{{ $order->indication ?: '—' }}</b></div>
    <div><small>Prescriber</small><b>{{ $order->provider?->name ?? 'Not yet' }}</b>@if($order->provider?->npi)<div class="rx-mute">NPI {{ $order->provider->npi }}</div>@endif</div>
    <div><small>Signed</small><b>{{ $order->signed_at ? $order->signed_at->timezone(config('app.local_timezone'))->format('M j, Y g:i A') : 'Not signed' }}</b></div>
</div>
