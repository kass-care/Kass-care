@extends('layouts.app')

@section('content')
@php $q = ['from' => $from->toDateString(), 'to' => $to->toDateString()]; @endphp
<div class="kc-page">
    <div class="kc-page-head">
        <div>
            <h1>Inspection binder</h1>
            <p class="kc-hint">When the licensor walks in, download everything in one click: each resident's face sheet, care plan, MAR, care given, notes, incidents and provider visits, plus your home's staff credentials and documents.</p>
        </div>
    </div>

    <form method="GET" class="kc-card" style="padding:16px 20px;display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;margin-bottom:16px">
        <div class="kc-field" style="margin:0"><label for="from">From</label><input id="from" type="date" name="from" class="kc-input" style="width:auto" value="{{ $q['from'] }}"></div>
        <div class="kc-field" style="margin:0"><label for="to">To</label><input id="to" type="date" name="to" class="kc-input" style="width:auto" value="{{ $q['to'] }}"></div>
        <button class="kc-btn kc-btn--ghost" type="submit">Change dates</button>
        <span class="kc-hint" style="margin:0 0 10px">Up to 3 months at a time.</span>
    </form>

    <div class="kc-callout" style="display:flex;gap:16px;align-items:center;justify-content:space-between;flex-wrap:wrap">
        <p style="margin:0"><b style="color:#fff">Everything for the inspector</b><br>Home binder plus one PDF per resident, in a ZIP file. {{ $from->format('M j') }} – {{ $to->format('M j, Y') }}.</p>
        <a class="kc-btn kc-btn--light" href="{{ route('facility.inspection.all', $q) }}">Download everything</a>
    </div>

    <div class="kc-card">
        <div class="kc-card-head"><h2>{{ $facility->name }}</h2><a class="kc-btn kc-btn--ghost kc-btn--sm" href="{{ route('facility.inspection.home', $q) }}">Home binder (PDF)</a></div>
        @forelse($residents as $r)
            <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;padding:12px 20px;border-top:1px solid var(--kc-line);flex-wrap:wrap">
                <div><b>{{ $r->name }}</b>@if($r->room)<span class="kc-list-sub"> · Room {{ $r->room }}</span>@endif</div>
                <a class="kc-btn kc-btn--ghost kc-btn--sm" href="{{ route('facility.inspection.resident', ['client' => $r->id] + $q) }}">Resident binder (PDF)</a>
            </div>
        @empty
            <div class="kc-empty">No residents yet.</div>
        @endforelse
    </div>
    <p class="kc-hint" style="margin-top:12px">These files contain private health information. Hand them only to the licensor, and delete copies you don't need. Every download is recorded.</p>
</div>
@endsection
