@extends('layouts.app')

@section('content')
<div class="kc-page">
    <div class="kc-page-head">
        <div>
            <h1>Timesheets</h1>
            <p class="kc-hint">Hours worked from caregiver check-ins and check-outs, {{ $from->format('M j') }} to {{ $to->format('M j, Y') }}. Download the spreadsheet for payroll.</p>
        </div>
    </div>
    @include('facility.agency._range')

    @forelse($byCaregiver as $name => $g)
        <div class="kc-card" style="margin-bottom:14px">
            <div class="kc-card-head"><h2>{{ $name }}</h2><span><b>{{ number_format($g->hours, 2) }} hours</b> · {{ $g->visits }} visits @if($g->flags) · <span style="color:var(--kc-amber)">{{ $g->flags }} to check</span>@endif</span></div>
            <div style="overflow-x:auto">
            <table class="kc-table">
                <thead><tr><th>Date</th><th>Client</th><th>Service</th><th>In</th><th>Out</th><th style="text-align:right">Hours</th><th>Location</th></tr></thead>
                <tbody>
                @foreach($g->rows as $r)
                    <tr>
                        <td>{{ \Illuminate\Support\Carbon::parse($r->date)->format('D M j') }}</td>
                        <td>{{ $r->client }}</td>
                        <td>{{ $r->service }}</td>
                        <td>{{ $r->in }}</td>
                        <td>{{ $r->out }}</td>
                        <td style="text-align:right">{{ number_format($r->hours, 2) }}</td>
                        <td>@if($r->flagged)<span style="color:var(--kc-amber)">⚠ {{ $r->inLocation }} / {{ $r->outLocation }}</span>@else {{ $r->inLocation }} @endif</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            </div>
        </div>
    @empty
        <div class="kc-card"><div class="kc-empty">No completed visits with check-in and check-out in these dates.</div></div>
    @endforelse
</div>
@endsection
