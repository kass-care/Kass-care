@extends('layouts.app')

@section('content')
@php
    $tz = config('app.local_timezone');
    $fmt = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v, 'UTC')->timezone($tz)->format('M j, g:i A') : '';
    $refills = $meds->where('refill', true);
    $controlled = $meds->where('is_controlled', true);
@endphp
<div class="kc-page">
    <div class="kc-page-head">
        <div>
            <h1>Medicine stock</h1>
            <p class="kc-hint">How much is on hand, what needs a refill, controlled-medicine counts, and whether as-needed doses work. Stock goes down by itself each time a caregiver signs a dose as given.</p>
        </div>
    </div>
    @if($errors->any())<div class="kc-flash kc-flash--err" role="alert" style="margin-bottom:14px">{{ $errors->first() }}</div>@endif

    <ul class="kc-stats">
        <li><strong style="{{ $refills->count() ? 'color:#9a2c1b' : '' }}">{{ $refills->count() }}</strong>need a refill</li>
        <li><strong>{{ $controlled->count() }}</strong>controlled</li>
        <li><strong>{{ $meds->whereNotNull('stock_on_hand')->count() }}</strong>of {{ $meds->count() }} tracked</li>
        <li><strong>{{ $prn->whereNull('prn_effect')->count() }}</strong>as-needed follow-ups missing</li>
    </ul>

    @if($refills->isNotEmpty())
        <div class="kc-callout">
            <p><b style="color:#fff">Order these from the pharmacy:</b></p>
            @foreach($refills as $m)
                <p style="margin:0 0 6px;display:flex;gap:10px;align-items:center;flex-wrap:wrap">{{ $m->client_name }} — {{ $m->medication_name }} {{ $m->dose }}: {{ $m->stock_on_hand }} left{{ $m->days_left !== null ? ' (' . $m->days_left . ' days)' : '' }}
                    @if(Route::has('facility.pharmacy.create'))<a class="kc-btn kc-btn--light kc-btn--sm" href="{{ route('facility.pharmacy.create', ['medication_id' => $m->id, 'mode' => 'refill']) }}">Request refill</a>@endif</p>
            @endforeach
        </div>
    @endif

    <div class="kc-card" style="margin-bottom:16px">
        <div class="kc-card-head"><h2>All active medicines</h2><span class="kc-hint">Open one to set its count, mark it controlled, or record a refill.</span></div>
        @forelse($meds as $m)
            <details style="border-top:1px solid var(--kc-line)">
                <summary style="display:flex;gap:12px;align-items:center;padding:12px 20px;cursor:pointer;flex-wrap:wrap">
                    <span style="flex:1;min-width:220px"><b>{{ $m->medication_name }} {{ $m->dose }}</b> <span class="kc-list-sub">· {{ $m->client_name }}</span>
                        @if($m->is_controlled) <span class="kc-pill kc-pill--none">🔒 Controlled</span>@endif
                        @if($m->is_prn) <span class="kc-pill kc-pill--scheduled">As needed</span>@endif
                    </span>
                    <span style="min-width:170px;text-align:right">
                        @if($m->stock_on_hand === null)
                            <span class="kc-hint">Not tracked</span>
                        @else
                            <b>{{ $m->stock_on_hand }}</b> on hand{{ $m->days_left !== null ? ' · ' . $m->days_left . ' days' : '' }}
                            @if($m->refill) <span class="kc-pill kc-pill--missed">Refill</span>@endif
                        @endif
                        @if($m->is_controlled)<div class="kc-list-sub">Last count: {{ $fmt($lastCounts[$m->id] ?? null) ?: 'never' }}</div>@endif
                    </span>
                </summary>
                <div style="padding:4px 20px 16px;display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:16px">
                    <form method="POST" action="{{ route('facility.med-stock.update', $m->id) }}">
                        @csrf @method('PUT')
                        <h3 style="font-size:15px;margin:8px 0">Settings</h3>
                        <label style="display:flex;gap:8px;align-items:center;margin-bottom:8px"><input type="hidden" name="is_controlled" value="0"><input type="checkbox" name="is_controlled" value="1" @checked($m->is_controlled)> Controlled medicine (count every shift)</label>
                        <div class="kc-field"><label>On hand now</label><input type="number" min="0" name="stock_on_hand" class="kc-input" value="{{ $m->stock_on_hand }}" placeholder="Not tracked"></div>
                        <div class="kc-field"><label>Tablets (or units) per dose</label><input type="number" min="1" max="20" name="units_per_dose" class="kc-input" value="{{ $m->units_per_dose ?: 1 }}"></div>
                        <div class="kc-field"><label>Remind me when fewer than this many days are left</label><input type="number" min="1" max="60" name="refill_days" class="kc-input" value="{{ $m->refill_days ?: 7 }}"></div>
                        <button class="kc-btn kc-btn--ghost kc-btn--sm" type="submit">Save</button>
                    </form>
                    <form method="POST" action="{{ route('facility.med-stock.movement', $m->id) }}">
                        @csrf
                        <h3 style="font-size:15px;margin:8px 0">Refill or waste</h3>
                        <div class="kc-field"><label>What happened</label><select name="type" class="kc-input"><option value="received">Refill received from pharmacy</option><option value="wasted">Wasted / destroyed</option></select></div>
                        <div class="kc-field"><label>How many</label><input type="number" min="1" name="quantity" class="kc-input" required></div>
                        <div class="kc-field"><label>Witness{{ $m->is_controlled ? ' (needed to waste a controlled medicine)' : ' (optional)' }}</label><input name="witness_name" class="kc-input" maxlength="120"></div>
                        <div class="kc-field"><label>Note</label><input name="note" class="kc-input" maxlength="500" placeholder="Pharmacy, prescription number, reason"></div>
                        <button class="kc-btn kc-btn--ghost kc-btn--sm" type="submit">Record</button>
                    </form>
                    @if($m->is_controlled)
                        <form method="POST" action="{{ route('facility.med-stock.count', $m->id) }}">
                            @csrf
                            <h3 style="font-size:15px;margin:8px 0">Count now</h3>
                            <div class="kc-field"><label>Number counted</label><input type="number" min="0" name="counted" class="kc-input" required></div>
                            <div class="kc-field"><label>Witness</label><input name="witness_name" class="kc-input" required maxlength="120"></div>
                            <div class="kc-field"><label>Note</label><input name="note" class="kc-input" maxlength="500"></div>
                            <button class="kc-btn kc-btn--ghost kc-btn--sm" type="submit">Save count</button>
                        </form>
                    @endif
                </div>
            </details>
        @empty
            <div class="kc-empty">No active medicines.</div>
        @endforelse
    </div>

    <div class="kc-card" style="margin-bottom:16px">
        <div class="kc-card-head"><h2>As-needed (PRN) doses · last 30 days</h2></div>
        <div class="kc-table-wrap"><table class="kc-table">
            <thead><tr><th>When</th><th>Resident</th><th>Medicine</th><th>Why</th><th>Did it work?</th><th>By</th></tr></thead>
            <tbody>
            @forelse($prn as $p)
                <tr>
                    <td>{{ $p->administered_at?->timezone($tz)->format('M j, g:i A') }}</td>
                    <td>{{ $p->client?->name }}</td><td>{{ $p->medication?->medication_name }}</td><td>{{ $p->prn_reason }}</td>
                    <td>@if($p->prn_effect)<span class="kc-pill kc-pill--{{ $p->prn_effect === 'effective' ? 'completed' : ($p->prn_effect === 'partly' ? 'in_progress' : 'missed') }}">{{ \App\Models\EmarAdministration::PRN_EFFECTS[$p->prn_effect] }}</span>{{ $p->prn_effect_note ? ' ' . $p->prn_effect_note : '' }}
                        @else<span class="kc-pill kc-pill--none">Not recorded</span>@endif</td>
                    <td>{{ $p->caregiver?->name }}</td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="kc-empty">No as-needed doses in the last 30 days.</div></td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div>

    <div class="kc-card">
        <div class="kc-card-head"><h2>Controlled medicine log</h2><span class="kc-hint">Every count, dose, refill and waste. Nothing here can be edited.</span></div>
        <div class="kc-table-wrap"><table class="kc-table">
            <thead><tr><th>When</th><th>Medicine</th><th>Resident</th><th>What</th><th style="text-align:right">Change</th><th style="text-align:right">On hand</th><th>By / witness</th><th>Note</th></tr></thead>
            <tbody>
            @forelse($log as $e)
                <tr>
                    <td>{{ $fmt($e->created_at) }}</td><td>{{ $e->medication_name }}</td><td>{{ $e->client_name }}</td>
                    <td>{{ \App\Support\MedStock::TYPES[$e->type] ?? $e->type }}
                        @if($e->type === 'count' && (int) $e->counted !== (int) $e->expected)<span class="kc-pill kc-pill--missed">Did not match ({{ $e->expected }} expected)</span>@endif</td>
                    <td style="text-align:right">{{ $e->change > 0 ? '+' : '' }}{{ $e->change }}</td><td style="text-align:right">{{ $e->balance_after }}</td>
                    <td>{{ $e->user_name }}{{ $e->witness_name ? ' / ' . $e->witness_name : '' }}</td><td>{{ $e->note }}</td>
                </tr>
            @empty
                <tr><td colspan="8"><div class="kc-empty">No controlled medicines yet. Open a medicine above and tick "Controlled medicine".</div></td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div>
</div>
@endsection
