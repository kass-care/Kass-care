@extends('layouts.app')

@section('content')
@include('pharmacy._style')
@php
    $rt = fn ($n, $p = []) => route($side . '.pharmacy.' . $n, $p);
    $isProv = $side === 'provider';
    $tabs = ['action' => 'Needs my action', 'open' => 'All open', 'done' => 'Finished', 'all' => 'Everything'];
    $tz = config('app.local_timezone');
@endphp
<div class="kc-page rx">
    <div class="rx-band">
        <div>
            <div class="rx-eyebrow">KassCare · Pharmacy center</div>
            <h1>{{ $isProv ? 'Prescriptions and refill requests' : 'Pharmacy orders' }}</h1>
            <p>{{ $isProv ? 'Review requests from your homes, sign prescriptions and send them to the pharmacy. Every answer from the pharmacy shows up here.' : 'Ask for refills, follow every order to the pharmacy and back, and check medicines in when they arrive.' }}</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
            @unless($isProv)<a class="rx-btn rx-btn--ghost" href="{{ route('facility.pharmacies.index') }}" style="background:transparent;color:#fff;border-color:#3d5a80">Our pharmacies</a>@endunless
            <a class="rx-btn rx-btn--white" href="{{ $rt('create') }}">{{ $isProv ? '+ New prescription' : '+ Request a medicine' }}</a>
        </div>
    </div>

    @if(session('success'))<div class="rx-flash rx-flash--ok" role="status">{{ session('success') }}</div>@endif

    <div class="rx-stats">
        <div class="rx-stat {{ $stats['action'] ? 'rx-stat--alert' : '' }}"><b>{{ $stats['action'] }}</b><span>need your action</span></div>
        <div class="rx-stat {{ $stats['problem'] ? 'rx-stat--alert' : '' }}"><b>{{ $stats['problem'] }}</b><span>problems from the pharmacy</span></div>
        <div class="rx-stat"><b>{{ $stats['at_pharmacy'] }}</b><span>at the pharmacy now</span></div>
        <div class="rx-stat"><b>{{ $stats['done_week'] }}</b><span>received this week</span></div>
    </div>

    <div class="rx-card">
        <div style="padding:0 12px;display:flex;justify-content:space-between;align-items:end;gap:10px;flex-wrap:wrap">
            <nav class="rx-tabs" aria-label="Order lists">
                @foreach($tabs as $k => $label)
                    <a href="{{ $rt('index', ['tab' => $k] + array_filter(['q' => request('q')])) }}" @if($tab === $k) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
            <form method="GET" action="{{ $rt('index') }}" style="padding:8px 0;display:flex;gap:6px">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <input class="rx-input" style="padding:7px 10px;font-size:14px;width:220px" type="search" name="q" value="{{ request('q') }}" placeholder="Resident, medicine, pharmacy" aria-label="Search orders">
                <button class="rx-btn rx-btn--ghost rx-btn--sm" type="submit">Search</button>
            </form>
        </div>
        <div style="border-top:1px solid var(--rx-line)">
            @forelse($orders as $o)
                <a class="rx-row" href="{{ $rt('show', $o->id) }}">
                    <div style="flex:1;min-width:240px">
                        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
                            <b style="font-size:16px">{{ $o->medication_name }} {{ $o->dosage }}</b>
                            @if($o->is_controlled)<span class="rx-tag rx-tag--red">Controlled</span>@endif
                            <span class="rx-tag">{{ config('pharmacy.order_types.' . $o->order_type, 'Prescription') }}</span>
                        </div>
                        <div class="rx-mute" style="margin-top:2px">
                            {{ $o->client?->name ?? 'Resident' }}
                            · {{ $o->pharmacy_name ?: 'No pharmacy yet' }}
                            · <span class="rx-num">{{ $o->rxNumber() }}</span>
                            · updated {{ $o->updated_at->timezone($tz)->diffForHumans() }}
                        </div>
                    </div>
                    <span class="rx-chip rx-chip--{{ $o->statusTone() }}">{{ $o->statusLabel() }}</span>
                </a>
            @empty
                <div style="padding:28px 18px;text-align:center" class="rx-mute">
                    {{ $tab === 'action' ? 'Nothing needs you right now. 🎉' : 'No orders here yet.' }}
                </div>
            @endforelse
        </div>
    </div>
    {{ $orders->links() }}
</div>
@endsection
