<!DOCTYPE html>
<html><head><meta charset="utf-8">@include('inspection._style')</head>
<body>
@php
    $tz = config('app.local_timezone');
    $dt = fn ($v, $f = 'M j, Y g:i A') => $v ? \Illuminate\Support\Carbon::parse($v, 'UTC')->timezone($tz)->format($f) : '';
    $d = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->format('M j, Y') : '';
    $credPill = ['valid' => ['ok', 'Valid'], 'expiring' => ['warn', 'Expiring'], 'expired' => ['bad', 'Expired'], 'no_expiry' => ['none', 'No expiry']];
    $expired = $staffRows->sum(fn ($r) => $r->credentials->where('state', 'expired')->count());
    $noPlan = $residents->filter(fn ($r) => ! $r->plan)->count();
    $overdue = $residents->where('review', 'overdue')->count();
@endphp
<div class="hdr">{{ $facility->name }} · Home inspection binder · CONFIDENTIAL</div>
<div class="ftr"><span class="pg"></span> · Printed {{ now($tz)->format('M j, Y g:i A') }} by {{ $printedBy }} · KassCare</div>

<div class="cover">
    <div class="eyebrow">Home inspection binder</div>
    <h1>{{ $facility->name }}</h1>
    <div class="muted">{{ $facility->address }}{{ $facility->phone ? ' · ' . $facility->phone : '' }}</div>
    <div class="muted">Records from {{ $from->format('F j, Y') }} to {{ $to->format('F j, Y') }}</div>
    <table class="facts" style="margin-top:10px">
        <tr><td class="k">Residents</td><td>{{ $residents->count() }}</td><td class="k">Staff</td><td>{{ $staffRows->count() }}</td></tr>
        <tr><td class="k">Care plans</td><td>{{ $residents->count() - $noPlan }} active{!! $noPlan ? ' · <span class="pill bad">' . $noPlan . ' missing</span>' : '' !!}{!! $overdue ? ' · <span class="pill bad">' . $overdue . ' review overdue</span>' : '' !!}</td>
            <td class="k">Credentials</td><td>{!! $expired ? '<span class="pill bad">' . $expired . ' expired</span>' : '<span class="pill ok">None expired</span>' !!}</td></tr>
        <tr><td class="k">Incidents</td><td>{{ $incidents->count() }} in this period</td><td class="k">Missed care</td>
            <td>{{ ($alerts['late_visit'] ?? 0) }} late visits · {{ ($alerts['missed_med'] ?? 0) }} unsigned doses · {{ $refusals }} care refusals</td></tr>
    </table>
</div>

<h2>1. Residents</h2>
<table><tr><th>Resident</th><th>Room</th><th>Date of birth</th><th>Care plan</th><th>Next review</th></tr>
    @forelse($residents as $r)
        <tr><td><b>{{ $r->client->name }}</b></td><td>{{ $r->client->room }}</td><td>{{ $d($r->client->date_of_birth) }}</td>
            <td>{!! $r->plan ? '<span class="pill ok">Active v' . $r->plan->version . '</span>' : '<span class="pill bad">Missing</span>' !!}</td>
            <td>{{ $r->plan ? $d($r->plan->next_review_date) : '' }}
                @if($r->review === 'overdue') <span class="pill bad">Overdue</span>@elseif($r->review === 'due_soon') <span class="pill warn">Due soon</span>@endif</td></tr>
    @empty
        <tr><td colspan="5" class="empty">No residents.</td></tr>
    @endforelse
</table>

<h2>2. Staff and credentials</h2>
<table><tr><th style="width:24%">Staff member</th><th>Role</th><th>Credential</th><th>Number</th><th>Expires</th><th>Status</th></tr>
    @forelse($staffRows as $row)
        @forelse($row->credentials as $i => $c)
            <tr>
                <td>@if($i === 0)<b>{{ $row->user->name }}</b>{{ $row->user->deactivated_at ? ' (inactive)' : '' }}@endif</td>
                <td>@if($i === 0){{ $row->user->role === 'admin' ? 'Owner / manager' : 'Caregiver' }}@endif</td>
                <td>{{ $c->type }}</td><td>{{ $c->reference }}</td><td>{{ $d($c->expires_on) }}</td>
                <td><span class="pill {{ $credPill[$c->state][0] }}">{{ $credPill[$c->state][1] }}</span></td>
            </tr>
        @empty
            <tr><td><b>{{ $row->user->name }}</b>{{ $row->user->deactivated_at ? ' (inactive)' : '' }}</td><td>{{ $row->user->role === 'admin' ? 'Owner / manager' : 'Caregiver' }}</td>
                <td colspan="4"><span class="pill warn">No credentials recorded in KassCare</span></td></tr>
        @endforelse
    @empty
        <tr><td colspan="6" class="empty">No staff.</td></tr>
    @endforelse
</table>

<h2>3. Home documents</h2>
@if($documents->isEmpty())
    <div class="empty">No home documents uploaded in KassCare.</div>
@else
    <table><tr><th>Document</th><th>Type</th><th>Uploaded</th><th>Expires</th></tr>
        @foreach($documents as $doc)
            @php $exp = $doc->expires_at ? \Illuminate\Support\Carbon::parse($doc->expires_at) : null; @endphp
            <tr><td>{{ $doc->title }}</td><td>{{ $doc->category }}</td><td>{{ $d($doc->created_at) }}</td>
                <td>{{ $d($doc->expires_at) }} @if($exp && $exp->isPast())<span class="pill bad">Expired</span>@endif</td></tr>
        @endforeach
    </table>
@endif

@if($readiness->isNotEmpty())
    <h2>4. Inspection readiness checklist</h2>
    <table><tr><th>Area</th><th>Item</th><th>Status</th><th>Due</th></tr>
        @foreach($readiness as $it)
            <tr><td>{{ $it->category }}</td><td>{{ $it->title }}</td>
                <td><span class="pill {{ in_array($it->status, ['complete', 'completed', 'done']) ? 'ok' : 'warn' }}">{{ ucfirst(str_replace('_', ' ', (string) $it->status)) }}</span></td>
                <td>{{ $d($it->due_date) }}</td></tr>
        @endforeach
    </table>
@endif

<h2>{{ $readiness->isNotEmpty() ? 5 : 4 }}. Incident log</h2>
@if($incidents->isEmpty())
    <div class="empty">No incidents in this period.</div>
@else
    <table><tr><th>When</th><th>Resident</th><th>Type</th><th>Severity</th><th>Provider / family told</th><th>Status</th></tr>
        @foreach($incidents as $i)
            <tr><td>{{ $dt($i->incident_datetime ?: $i->created_at) }}</td><td>{{ $i->client_name }}</td><td>{{ $i->incident_type }}</td><td>{{ $i->severity }}</td>
                <td>{{ $i->provider_notified ? 'yes' : 'no' }} / {{ $i->family_notified ? 'yes' : 'no' }}</td><td>{{ $i->status }}</td></tr>
        @endforeach
    </table>
@endif
</body></html>
