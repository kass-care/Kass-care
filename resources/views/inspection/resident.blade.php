<!DOCTYPE html>
<html><head><meta charset="utf-8">@include('inspection._style')</head>
<body>
@php
    $tz = config('app.local_timezone');
    $dt = fn ($v, $f = 'M j, Y g:i A') => $v ? \Illuminate\Support\Carbon::parse($v, 'UTC')->timezone($tz)->format($f) : '';
    $d = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->format('M j, Y') : '';
    $sections = config('care_plan.sections');
@endphp
<div class="hdr">{{ $facility->name }} · Inspection binder · {{ $client->name }} · CONFIDENTIAL — contains protected health information</div>
<div class="ftr"><span class="pg"></span> · Printed {{ now($tz)->format('M j, Y g:i A') }} by {{ $printedBy }} · KassCare</div>

<div class="cover">
    <div class="eyebrow">Resident inspection binder</div>
    <h1>{{ $client->name }}</h1>
    <div class="muted">{{ $facility->name }}{{ $facility->address ? ' · ' . $facility->address : '' }}</div>
    <div class="muted">Records from {{ $from->format('F j, Y') }} to {{ $to->format('F j, Y') }}</div>
    <table class="facts" style="margin-top:10px">
        <tr><td class="k">Contents</td><td>1. Face sheet &nbsp; 2. Negotiated care plan &nbsp; 3. Medications and MAR &nbsp; 4. Care given &nbsp; 5. Care notes &nbsp; 6. Incidents &nbsp; 7. Provider visits &nbsp; 8. Documents on file</td></tr>
    </table>
</div>

<h2>1. Face sheet</h2>
<table class="facts">
    <tr><td class="k">Name</td><td><b>{{ $client->name }}</b></td><td class="k">Record no.</td><td>{{ $client->mrn }}</td></tr>
    <tr><td class="k">Date of birth</td><td>{{ $d($client->date_of_birth) }}</td><td class="k">Gender</td><td>{{ ucfirst((string) $client->gender) }}</td></tr>
    <tr><td class="k">Room</td><td>{{ $client->room }}</td><td class="k">Pharmacy</td><td>{{ $client->pharmacy }}</td></tr>
    <tr><td class="k">Primary care</td><td>{{ $client->primary_care_provider }}</td><td class="k">Other providers</td><td>{{ collect([$client->psychiatrist, $client->cardiologist])->filter()->implode(', ') }}</td></tr>
</table>
@if($client->allergies)<div class="alert">Allergies: {{ $client->allergies }}</div>@endif
<h3>Diagnoses</h3>
@if($diagnoses->isEmpty())
    <div class="empty">{{ $client->diagnosis ?: 'None recorded.' }}</div>
@else
    <table><tr><th>Code</th><th>Diagnosis</th><th>Status</th></tr>
        @foreach($diagnoses as $dx)<tr><td>{{ $dx->icd_code }}</td><td>{{ $dx->diagnosis_name }}</td><td>{{ ucfirst((string) $dx->status) }}</td></tr>@endforeach
    </table>
@endif
<h3>Family and representatives</h3>
@forelse($family as $f)
    <div>{{ $f->name }}{{ $f->relationship ? ' (' . $f->relationship . ')' : '' }} · {{ $f->phone }} {{ $f->email }}</div>
@empty
    <div class="empty">None on file in KassCare.</div>
@endforelse

<div class="break"></div>
<h2>Kardex (what caregivers see)</h2>
@include('kardex._card', ['k' => \App\Support\Kardex::for($client), 'photoSrc' => \App\Http\Controllers\Facility\KardexController::dataUri($client->photo)])

<div class="break"></div>
<h2>2. Negotiated care plan</h2>
@if($plan)
    <table class="facts">
        <tr><td class="k">Version</td><td>{{ $plan->version }} ({{ $plan->plan_type === 'preliminary' ? 'preliminary' : 'full' }})</td><td class="k">Effective</td><td>{{ $d($plan->effective_date) }}</td></tr>
        <tr><td class="k">Next review</td><td>{{ $d($plan->next_review_date) }}
            @if($plan->reviewState() === 'overdue') <span class="pill bad">Overdue</span>@elseif($plan->reviewState() === 'due_soon') <span class="pill warn">Due soon</span>@endif</td>
            <td class="k">Medication support</td><td>{{ config('care_plan.medication_support')[$plan->medication_support] ?? '' }}</td></tr>
        <tr><td class="k">Signed by home</td><td>{{ $plan->provider_signed_name }} {{ $dt($plan->provider_signed_at, 'M j, Y') }}</td>
            <td class="k">Signed by resident</td><td>{{ $plan->resident_signed_name }}{{ $plan->resident_signed_relationship ? ' (' . $plan->resident_signed_relationship . ')' : '' }} {{ $dt($plan->resident_signed_at, 'M j, Y') }}</td></tr>
    </table>
    <table>
        <tr><th style="width:18%">Area</th><th>Needs</th><th>Can do</th><th>Preferences</th><th>How staff help (who, how often)</th></tr>
        @foreach($sections as $key => [$title])
            @php $s = $plan->section($key); @endphp
            @if(array_filter($s))
                <tr><td><b>{{ $title }}</b></td><td>{{ $s['needs'] }}</td><td>{{ $s['can_do'] }}</td><td>{{ $s['preferences'] }}</td>
                    <td>{{ $s['support'] }}@if($s['who'] || $s['how_often'])<div class="muted">{{ collect([$s['who'], $s['how_often']])->filter()->implode(' · ') }}</div>@endif</td></tr>
            @endif
        @endforeach
    </table>
    @foreach(['resident_strengths' => 'Strengths', 'resident_goals' => 'Goals', 'advance_directives' => 'Advance directives', 'emergency_evacuation' => 'Emergency evacuation'] as $f => $label)
        @if($plan->$f)<div><b>{{ $label }}:</b> {{ $plan->$f }}</div>@endif
    @endforeach
@else
    <div class="alert">No active (signed) care plan.</div>
@endif
@if($planHistory->count() > 1)
    <h3>Care plan history</h3>
    <table><tr><th>Version</th><th>Status</th><th>Effective</th><th>Next review</th></tr>
        @foreach($planHistory as $p)<tr><td>{{ $p->version }}</td><td>{{ ucfirst($p->status) }}</td><td>{{ $d($p->effective_date) }}</td><td>{{ $d($p->next_review_date) }}</td></tr>@endforeach
    </table>
@endif

<div class="break"></div>
<h2>3. Medications and administration record (MAR)</h2>
@if($meds->isEmpty())
    <div class="empty">No medications.</div>
@else
    <table><tr><th>Medication</th><th>Dose</th><th>Route</th><th>How often</th><th>Times</th><th>Status</th><th>Start</th></tr>
        @foreach($meds as $m)
            <tr><td><b>{{ $m->medication_name }}</b>@if($m->instructions)<div class="muted">{{ $m->instructions }}</div>@endif</td>
                <td>{{ $m->dose }}</td><td>{{ $m->route }}</td><td>{{ $m->frequency }}</td>
                <td>{{ implode(', ', (array) (json_decode((string) $m->emar_times, true) ?: [])) }}{{ $m->is_prn ? ' (as needed)' : '' }}</td>
                <td>{{ ucfirst((string) $m->status) }}</td><td>{{ $d($m->start_date) }}</td></tr>
        @endforeach
    </table>
    <div class="muted">MAR key: G given · R refused · H held · M missed · S side effects · blank = not recorded in KassCare</div>
    @foreach($grid as $month => $g)
        <h3>{{ $month }}</h3>
        <table class="mar">
            <tr><th class="med" style="text-align:left;padding-left:3px">Medication · time</th>
                @for($day = $g['first']; $day <= $g['last']; $day++)<th>{{ $day }}</th>@endfor</tr>
            @foreach($g['rows'] as $row)
                <tr><td class="med">{{ \Illuminate\Support\Str::limit($row['med'], 30) }} · {{ $row['slot'] }}</td>
                    @for($day = $g['first']; $day <= $g['last']; $day++)
                        @php $c = $row['days'][$day] ?? ''; @endphp
                        <td class="{{ $c }}">{{ $c }}</td>
                    @endfor
                </tr>
            @endforeach
        </table>
    @endforeach
    <h3>Refused, held, missed or corrected doses</h3>
    @if($exceptions->isEmpty())
        <div class="empty">None in this period.</div>
    @else
        <table><tr><th>Date</th><th>Time</th><th>Medication</th><th>Result</th><th>By</th><th>Notes</th></tr>
            @foreach($exceptions as $e)
                <tr><td>{{ $d($e->date) }}</td><td>{{ $e->slot }}</td><td>{{ $e->med }}</td><td>{{ ucfirst(str_replace('_', ' ', $e->status)) }}{{ $e->corrected ? ' (corrected)' : '' }}</td><td>{{ $e->by }}</td><td>{{ $e->notes }}{{ $e->reason ? ' Reason: ' . $e->reason : '' }}</td></tr>
            @endforeach
        </table>
    @endif

    <h3>As-needed (PRN) doses and results</h3>
    @if($prnDoses->isEmpty())
        <div class="empty">None in this period.</div>
    @else
        <table><tr><th>When</th><th>Medication</th><th>Why given</th><th>Did it work?</th><th>By</th></tr>
            @foreach($prnDoses as $p)
                <tr><td>{{ $dt($p->at) }}</td><td>{{ $p->med }}</td><td>{{ $p->reason }}</td>
                    <td>@if($p->effect)<span class="pill {{ $p->effect === 'effective' ? 'ok' : ($p->effect === 'partly' ? 'warn' : 'bad') }}">{{ \App\Models\EmarAdministration::PRN_EFFECTS[$p->effect] ?? $p->effect }}</span> {{ $p->effect_note }}@else<span class="pill none">Not recorded</span>@endif</td>
                    <td>{{ $p->by }}</td></tr>
            @endforeach
        </table>
    @endif
@endif
@if($controlledLog->isNotEmpty())
    <h3>Controlled medication log</h3>
    <table><tr><th>When</th><th>Medication</th><th>What</th><th>Change</th><th>On hand</th><th>By / witness</th><th>Note</th></tr>
        @foreach($controlledLog as $e)
            <tr><td>{{ $dt($e->created_at) }}</td><td>{{ $e->medication_name }}</td>
                <td>{{ \App\Support\MedStock::TYPES[$e->type] ?? $e->type }}@if($e->type === 'count' && (int) $e->counted !== (int) $e->expected) <span class="pill bad">Expected {{ $e->expected }}</span>@endif</td>
                <td>{{ $e->change > 0 ? '+' : '' }}{{ $e->change }}</td><td>{{ $e->balance_after }}</td><td>{{ $e->user_name }}{{ $e->witness_name ? ' / ' . $e->witness_name : '' }}</td><td>{{ $e->note }}</td></tr>
        @endforeach
    </table>
@endif

<div class="break"></div>
<h2>4. Care given (care plan checklist)</h2>
@if($taskDays->isEmpty())
    <div class="empty">No checklist entries in this period.</div>
@else
    <table><tr><th>Date</th><th>Done</th><th>Refused</th><th>Not needed</th></tr>
        @foreach($taskDays as $day => $c)
            <tr><td>{{ $d($day) }}</td><td>{{ $c['done'] }}</td><td>{!! $c['refused'] ? '<span class="pill bad">' . $c['refused'] . '</span>' : '0' !!}</td><td>{{ $c['not_needed'] }}</td></tr>
        @endforeach
    </table>
    @php $refusals = $tasks->where('status', 'refused'); @endphp
    @if($refusals->isNotEmpty())
        <h3>Refusals</h3>
        <table><tr><th>When</th><th>Task</th><th>By</th><th>What happened</th></tr>
            @foreach($refusals as $r)<tr><td>{{ $dt($r->checked_at) }}</td><td>{{ $r->task_label }}</td><td>{{ $r->user?->name }}</td><td>{{ $r->note }}</td></tr>@endforeach
        </table>
    @endif
@endif

<h2>5. Care notes and vital signs</h2>
@forelse($careLogs as $l)
    @php $adls = json_decode((string) $l->adls, true) ?: []; $vit = json_decode((string) $l->vitals, true) ?: []; @endphp
    <div style="border-bottom:1px solid #e3ebe9;padding:4px 0">
        <b>{{ $dt($l->created_at) }}</b> · {{ $l->caregiver_name ?: 'Caregiver' }}
        @if($vit)<div><span class="muted">Vitals:</span> {{ collect($vit)->map(fn ($v, $k) => str_replace('_', ' ', $k) . ' ' . $v)->implode(' · ') }}</div>@endif
        @if($adls)<div><span class="muted">ADLs:</span> {{ collect($adls)->map(fn ($v, $k) => ucfirst(str_replace('_', ' ', $k)) . ': ' . (is_array($v) ? implode(', ', $v) : $v))->implode(' · ') }}</div>@endif
        @if($l->notes)<div>{{ $l->notes }}</div>@endif
    </div>
@empty
    <div class="empty">No care notes in this period.</div>
@endforelse

<h2>6. Incidents</h2>
@forelse($incidents as $i)
    <div style="border-bottom:1px solid #e3ebe9;padding:4px 0">
        <b>{{ $dt($i->incident_datetime ?: $i->created_at) }}</b> · {{ $i->incident_type }} · severity {{ $i->severity }} · reported by {{ $i->reporter }} · status {{ $i->status }}
        <div>{{ $i->description }}</div>
        @if($i->immediate_action)<div><span class="muted">Action taken:</span> {{ $i->immediate_action }}</div>@endif
        <div class="muted">Provider notified: {{ $i->provider_notified ? 'yes' : 'no' }} · Family notified: {{ $i->family_notified ? 'yes' : 'no' }} · 911: {{ $i->ems_called ? 'yes' : 'no' }} · Hospital: {{ $i->hospital_transfer ? 'yes' : 'no' }}</div>
        @if($i->admin_review_notes)<div><span class="muted">Review:</span> {{ $i->admin_review_notes }}</div>@endif
    </div>
@empty
    <div class="empty">No incidents in this period.</div>
@endforelse

<h2>7. Provider visits (signed notes)</h2>
@forelse($providerNotes as $n)
    <div style="border-bottom:1px solid #e3ebe9;padding:4px 0">
        <b>{{ $dt($n->signed_at ?: $n->created_at, 'M j, Y') }}</b> · {{ $n->provider_name }}
        @if($n->chief_complaint)<div><span class="muted">Reason:</span> {{ $n->chief_complaint }}</div>@endif
        @if($n->assessment)<div><span class="muted">Assessment:</span> {{ $n->assessment }}</div>@endif
        @if($n->plan)<div><span class="muted">Plan:</span> {{ $n->plan }}</div>@endif
    </div>
@empty
    <div class="empty">No signed provider notes in this period.</div>
@endforelse

<h2>8. Documents on file</h2>
@if($documents->isEmpty())
    <div class="empty">No documents uploaded in KassCare.</div>
@else
    <table><tr><th>Document</th><th>Type</th><th>Uploaded</th><th>Expires</th></tr>
        @foreach($documents as $doc)
            @php $exp = $doc->expires_at ? \Illuminate\Support\Carbon::parse($doc->expires_at) : null; @endphp
            <tr><td>{{ $doc->title }}</td><td>{{ $doc->category }}</td><td>{{ $d($doc->created_at) }}</td>
                <td>{{ $d($doc->expires_at) }} @if($exp && $exp->isPast())<span class="pill bad">Expired</span>@endif</td></tr>
        @endforeach
    </table>
@endif
</body></html>
