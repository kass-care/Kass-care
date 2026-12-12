@extends('layouts.app')

@section('content')
<div class="kc-page">
    <div class="kc-page-head">
        <div>
            <h1>My homes</h1>
            <p class="kc-hint">
                {{ $plans[$owner->plan ?? 'facility']['name'] ?? 'Facility' }} plan ·
                {{ $limit === null ? 'unlimited homes' : count($homes) . ' of ' . $limit . ' homes used' }}.
                Each home keeps its own residents, caregivers and records.
            </p>
        </div>
    </div>

    <div class="kc-grid kc-grid--2-1">
        <div class="kc-card">
            <div class="kc-card-head"><h2>Your homes</h2></div>
            @foreach($homes as $h)
                <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;padding:14px 20px;border-top:1px solid var(--kc-line)">
                    <div><b>{{ $h->name }}</b>@if($h->address)<div class="kc-list-sub">{{ $h->address }}</div>@endif</div>
                    @if((int) $current === (int) $h->id)
                        <span class="kc-pill kc-pill--completed">Working here now</span>
                    @else
                        <form method="POST" action="{{ route('select.facility', $h->id) }}">@csrf<button class="kc-btn kc-btn--ghost kc-btn--sm" type="submit">Switch to this home</button></form>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="kc-card">
            <div class="kc-card-head"><h2>Add a home</h2></div>
            @if($limit !== null && count($homes) >= $limit)
                <div class="kc-form">
                    <p class="kc-hint">Your plan covers {{ $limit }} homes. Facility Unlimited ({{ $plans['facility_unlimited']['price_label'] }}) has no limit.</p>
                    <a class="kc-btn kc-btn--primary" href="{{ route('billing.index') }}">Upgrade in Billing</a>
                </div>
            @else
                <form method="POST" action="{{ route('facility.homes.store') }}" class="kc-form">
                    @csrf
                    <div class="kc-field"><label for="name">Home name</label><input id="name" name="name" class="kc-input" required maxlength="255" value="{{ old('name') }}">@error('name')<p class="kc-field-error">{{ $message }}</p>@enderror</div>
                    <div class="kc-field"><label for="address">Address</label><input id="address" name="address" class="kc-input" maxlength="255" value="{{ old('address') }}"></div>
                    <div class="kc-field"><label for="phone">Phone</label><input id="phone" name="phone" class="kc-input" maxlength="50" value="{{ old('phone') }}" inputmode="tel"></div>
                    <button class="kc-btn kc-btn--primary" type="submit">Add home</button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
