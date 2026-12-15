@extends('layouts.app')

@section('content')
@php
    $t = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->format('g:i A') : null;
    $local = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v, 'UTC')->timezone(config('app.local_timezone'))->format('g:i A') : null;
@endphp
<div class="kc-page">
    <div class="kc-page-head">
        <div>
            <h1>Schedule · {{ $day->format('l, F j') }}</h1>
            <p class="kc-hint">Every visit today by caregiver, with each client's address. Times are your local time.</p>
        </div>
        <form method="GET" style="display:flex;gap:8px;align-items:center">
            <a class="kc-btn kc-btn--ghost kc-btn--sm" href="?date={{ $day->copy()->subDay()->toDateString() }}">← Previous day</a>
            <input type="date" name="date" class="kc-input" style="width:auto" value="{{ $day->toDateString() }}" onchange="this.form.submit()" aria-label="Choose a day">
            <a class="kc-btn kc-btn--ghost kc-btn--sm" href="?date={{ $day->copy()->addDay()->toDateString() }}">Next day →</a>
        </form>
    </div>

    @forelse($groups as $caregiver => $visits)
        <div class="kc-card" style="margin-bottom:14px">
            <div class="kc-card-head"><h2>{{ $caregiver }}</h2><span class="kc-hint">{{ $visits->count() }} {{ \Illuminate\Support\Str::plural('visit', $visits->count()) }}</span></div>
            @foreach($visits as $v)
                @php
                    $c = $v->client;
                    $addr = $c ? trim(implode(', ', array_filter([$c->address, $c->city, trim(($c->state ?? '') . ' ' . ($c->zip ?? ''))]))) : '';
                    $flag = in_array($v->check_in_location_status, ['far','no_gps']) || in_array($v->check_out_location_status, ['far','no_gps']);
                @endphp
                <div style="display:flex;gap:16px;align-items:flex-start;padding:14px 20px;border-top:1px solid var(--kc-line);flex-wrap:wrap">
                    <div style="width:120px;font-weight:700">{{ $t($v->scheduled_start) ?? 'Any time' }}@if($v->scheduled_end)<div class="kc-list-sub">to {{ $t($v->scheduled_end) }}{{ \App\Support\TimeInput::overnight($v->scheduled_start, $v->scheduled_end) ? ' (next day)' : '' }}</div>@endif</div>
                    <div style="flex:1;min-width:220px">
                        <b>{{ $c?->name ?? 'Client' }}</b> · {{ $services[$v->service_code] ?? ($v->activity ?: 'Visit') }}
                        @if($addr)
                            <div class="kc-list-sub">{{ $addr }} · <a href="https://www.google.com/maps/dir/?api=1&destination={{ urlencode($addr) }}" target="_blank" rel="noopener">Directions</a></div>
                        @elseif($c)
                            <div class="kc-list-sub"><a href="{{ route('facility.agency.client-home', $c->id) }}">Add home address</a></div>
                        @endif
                        @if($c?->home_notes)<div class="kc-list-sub">Note: {{ $c->home_notes }}</div>@endif
                    </div>
                    <div style="text-align:right;min-width:170px">
                        <span class="kc-pill kc-pill--{{ $v->status === 'completed' ? 'completed' : ($v->status === 'in_progress' ? 'in_progress' : ($v->status === 'missed' ? 'missed' : '')) }}">{{ ucfirst(str_replace('_', ' ', $v->status)) }}</span>
                        @if($v->check_in_time)<div class="kc-list-sub">In {{ $local($v->check_in_time) }}@if($v->check_out_time) · Out {{ $local($v->check_out_time) }}@endif</div>@endif
                        @if($flag)<div class="kc-list-sub" style="color:var(--kc-amber)">⚠ Check location</div>@endif
                    </div>
                </div>
            @endforeach
        </div>
    @empty
        <div class="kc-card"><div class="kc-empty">No visits on this day. <a href="{{ route('facility.visits.create') }}">Schedule a visit</a></div></div>
    @endforelse
</div>
@endsection
