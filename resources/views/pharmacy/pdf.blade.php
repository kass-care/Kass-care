<!DOCTYPE html>
<html><head><meta charset="utf-8">
<style>
    @page { margin: 34px 38px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #0f1f33; }
    .band { background: #0b2545; color: #fff; padding: 14px 16px; }
    .band td { color: #fff; vertical-align: top; }
    .muted { color: #5b6b7f; }
    h1 { font-size: 20px; margin: 0; }
    .box { border: 1px solid #c5d1df; padding: 10px 12px; margin-top: 10px; }
    .lab { font-size: 8px; letter-spacing: 1px; text-transform: uppercase; color: #5b6b7f; font-weight: bold; }
    .val { font-size: 12px; font-weight: bold; }
    .grid td { border: 1px solid #dbe4ee; padding: 6px 8px; vertical-align: top; width: 25%; }
    .rx { font-size: 34px; font-weight: bold; color: #0b2545; font-family: DejaVu Serif, serif; }
    .drug { font-size: 18px; font-weight: bold; color: #0b2545; }
    .alert { background: #fdecea; border: 1px solid #f3c1bd; color: #8f1d14; padding: 7px 10px; font-weight: bold; margin-top: 10px; }
    .sig { border-left: 4px solid #13315c; background: #f3f8ff; padding: 8px 10px; margin-top: 8px; font-size: 13px; }
    .line { border-bottom: 1px solid #0f1f33; height: 26px; }
    .foot { position: fixed; bottom: -14px; left: 0; right: 0; font-size: 8px; color: #5b6b7f; text-align: center; }
</style></head>
<body>
@php
    $c = $order->client; $p = $order->provider; $tz = config('app.local_timezone');
    $f = \App\Models\Facility::find($order->facility_id);
@endphp
<div class="foot">{{ $order->rxNumber() }} · Printed {{ now($tz)->format('M j, Y g:i A') }} from KassCare · CONFIDENTIAL — protected health information</div>

<table class="band" width="100%" cellspacing="0"><tr>
    <td><div style="font-size:9px;letter-spacing:2px;color:#8fb3d9;font-weight:bold">PRESCRIPTION · {{ strtoupper(config('pharmacy.order_types.' . $order->order_type, 'Prescription')) }}</div>
        <h1>{{ $p?->name ?? 'Prescriber' }}</h1>
        <div>{{ collect([$p?->npi ? 'NPI ' . $p->npi : null, $p?->phone, $p?->email])->filter()->implode(' · ') }}</div>
        @if($p?->billing_address)<div>{{ $p->billing_address }}, {{ $p->billing_city }} {{ $p->billing_state }} {{ $p->billing_zip }}</div>@endif</td>
    <td style="text-align:right"><div style="font-size:16px;font-weight:bold">{{ $order->rxNumber() }}</div>
        <div>Date: {{ ($order->signed_at ?? $order->prescribed_at ?? $order->created_at)->timezone($tz)->format('m/d/Y') }}</div></td>
</tr></table>

<table width="100%" cellspacing="0" class="grid" style="margin-top:10px;border-collapse:collapse">
    <tr>
        <td colspan="2"><div class="lab">Patient</div><div class="val">{{ $c?->name }}</div></td>
        <td><div class="lab">Date of birth</div><div class="val">{{ $c?->date_of_birth ? \Illuminate\Support\Carbon::parse($c->date_of_birth)->format('m/d/Y') : '—' }}</div></td>
        <td><div class="lab">Sex</div><div class="val">{{ $c?->gender ? ucfirst($c->gender) : '—' }}</div></td>
    </tr>
    <tr>
        <td colspan="2"><div class="lab">Lives at (deliver to)</div><div class="val">{{ $f?->name }}</div><div>{{ $f?->address }}</div>@if($f?->phone)<div>{{ $f->phone }}</div>@endif</td>
        <td colspan="2"><div class="lab">Pharmacy</div><div class="val">{{ $order->pharmacy_name ?: '—' }}</div><div>{{ collect([$order->pharmacy_phone ? 'Ph ' . $order->pharmacy_phone : null, $order->pharmacy_fax ? 'Fax ' . $order->pharmacy_fax : null])->filter()->implode(' · ') }}</div></td>
    </tr>
</table>

<div class="alert">ALLERGIES: {{ $order->allergies ?: ($c?->allergies ?: 'None recorded') }}</div>

<table width="100%" style="margin-top:10px"><tr>
    <td style="width:60px;vertical-align:top"><div class="rx" style="font-style:italic">Rx</div></td>
    <td style="vertical-align:top">
        <div class="drug">{{ $order->medication_name }} {{ $order->dosage }}</div>
        <div class="sig"><b>Sig:</b> {{ collect([$order->route, $order->frequency, $order->instructions])->filter()->implode(' · ') ?: '—' }}</div>
        <table width="100%" class="grid" style="margin-top:8px;border-collapse:collapse"><tr>
            <td><div class="lab">Quantity</div><div class="val">{{ $order->quantity ?? '—' }}@if($order->quantity) ({{ \App\Support\NumberWords::say((int) $order->quantity) }})@endif</div></td>
            <td><div class="lab">Days supply</div><div class="val">{{ $order->days_supply ?? '—' }}</div></td>
            <td><div class="lab">Refills</div><div class="val">{{ $order->refills ?? 0 }}</div></td>
            <td><div class="lab">Substitution</div><div class="val">{{ $order->dispense_as_written ? 'Dispense as written' : 'Generic allowed' }}</div></td>
        </tr></table>
        @if($order->indication)<div style="margin-top:6px"><span class="lab">Reason:</span> {{ $order->indication }}</div>@endif
        @if($order->is_prn)<div style="margin-top:4px"><b>As needed (PRN)</b></div>@endif
        @if($order->is_controlled)<div style="margin-top:4px;color:#b42318"><b>Controlled substance</b> — valid only with the prescriber's handwritten signature below or through EPCS.</div>@endif
    </td>
</tr></table>

<table width="100%" style="margin-top:26px"><tr>
    <td style="width:55%;vertical-align:bottom">
        @if($order->signed_at && ! $order->is_controlled)
            <div class="lab">Electronically signed</div>
            <div class="val">{{ $order->signed_name }} · {{ $order->signed_at->timezone($tz)->format('M j, Y g:i A') }}</div>
        @else
            <div class="line"></div><div class="lab" style="margin-top:3px">Prescriber signature</div>
        @endif
    </td>
    <td style="width:5%"></td>
    <td style="vertical-align:bottom">@if($order->signed_at && ! $order->is_controlled)<div class="lab">Date</div><div class="val">{{ $order->signed_at->timezone($tz)->format('m/d/Y') }}</div>@else<div class="line"></div><div class="lab" style="margin-top:3px">Date</div>@endif</td>
</tr></table>

@if($order->order_type === 'refill' && ! $order->signed_at)
    <div class="box"><b>Refill request from the home.</b> Please refill under the current prescription, or contact the prescriber if no refills remain.</div>
@endif
@if($order->public_token && $order->token_expires_at?->isFuture())
    <div class="box"><span class="lab">Pharmacy: update the home online</span><div>{{ route('pharmacy.portal', $order->public_token) }}</div></div>
@endif
</body></html>
