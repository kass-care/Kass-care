@extends('layouts.app')

@section('content')
<div class="kc-page">
    <div class="kc-page-head">
        <div>
            <h1>EVV export</h1>
            <p class="kc-hint">Electronic Visit Verification for Medicaid personal care: for each visit, the type of service, who received it, who gave it, the date, the location, and the start and end times. Download the spreadsheet to send with your Medicaid billing, or to load into your state's system.</p>
        </div>
    </div>
    @include('facility.agency._range')

    @php $gaps = $missing['client_id']->count() + $missing['caregiver_id']->count() + $missing['service'] + $missing['location']; @endphp
    <div class="kc-tiles">
        <div class="kc-tile"><b>{{ $rows->count() }}</b><span>Verified visits</span></div>
        <div class="kc-tile {{ $missing['service'] ? 'kc-tile--warn' : '' }}"><b>{{ $missing['service'] }}</b><span>Visits without a service type</span></div>
        <div class="kc-tile {{ $missing['location'] ? 'kc-tile--warn' : '' }}"><b>{{ $missing['location'] }}</b><span>Visits with a location to check</span></div>
    </div>

    @if($missing['client_id']->isNotEmpty() || $missing['caregiver_id']->isNotEmpty())
        <div class="kc-callout" style="margin-bottom:16px">
            @if($missing['client_id']->isNotEmpty())<p style="margin:0 0 6px"><b>Clients without a ProviderOne (Medicaid) ID:</b> {{ $missing['client_id']->implode(', ') }}. Add it on each client's Home details page.</p>@endif
            @if($missing['caregiver_id']->isNotEmpty())<p style="margin:0"><b>Caregivers without a ProviderOne ID:</b> {{ $missing['caregiver_id']->implode(', ') }}. Add it on each caregiver's Edit page.</p>@endif
        </div>
    @elseif($rows->isNotEmpty() && ! $gaps)
        <div class="kc-callout" style="margin-bottom:16px">✓ Every visit in these dates has all EVV details.</div>
    @endif

    <div class="kc-card">
        <div style="overflow-x:auto">
        <table class="kc-table">
            <thead><tr><th>Date</th><th>Client</th><th>Caregiver</th><th>Service</th><th>Start</th><th>End</th><th>Location</th></tr></thead>
            <tbody>
            @forelse($rows as $r)
                <tr>
                    <td>{{ $r->date }}</td>
                    <td>{{ $r->client }}@if(!$r->clientMedicaid) <span class="kc-list-sub">· no ID</span>@endif</td>
                    <td>{{ $r->caregiver }}@if(!$r->caregiverP1) <span class="kc-list-sub">· no ID</span>@endif</td>
                    <td>{{ $r->serviceCode ? $r->serviceCode . ' · ' : '' }}{{ $r->service }}</td>
                    <td>{{ $r->in }}</td>
                    <td>{{ $r->out }}</td>
                    <td>@if($r->flagged)<span style="color:var(--kc-amber)">⚠ {{ $r->inLocation }}</span>@else {{ $r->inLocation }} @endif</td>
                </tr>
            @empty
                <tr><td colspan="7"><div class="kc-empty">No completed visits in these dates.</div></td></tr>
            @endforelse
            </tbody>
        </table>
        </div>
    </div>
</div>
@endsection
