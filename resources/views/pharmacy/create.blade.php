@extends('layouts.app')

@section('content')
@include('pharmacy._style')
@php
    $isProv = $side === 'provider';
    $editing = isset($order);
    $o = $editing ? $order : null;
    $v = fn ($k, $d = null) => old($k, $o?->{$k} ?? $d);
    $types = config('pharmacy.order_types');
    if (! $isProv) { unset($types['discontinue']); }
@endphp
<div class="kc-page rx" style="max-width:980px">
    <div class="rx-band">
        <div>
            <div class="rx-eyebrow">KassCare · Pharmacy center</div>
            <h1>{{ $editing ? ($o->status === 'requested' ? 'Review the request' : 'Edit prescription') . ' · ' . $o->rxNumber() : ($isProv ? 'New prescription' : 'Request a medicine') }}</h1>
            <p>{{ $isProv ? 'Fill it in, check the allergies, and sign. You send it to the pharmacy on the next page.' : 'Ask your provider for a new medicine or a change, or ask the pharmacy to refill one the resident already takes.' }}</p>
        </div>
        <a class="rx-btn rx-btn--ghost" style="background:transparent;color:#fff;border-color:#3d5a80" href="{{ $editing ? route('provider.pharmacy.show', $o->id) : route($side . '.pharmacy.index') }}">Back</a>
    </div>

    @if($errors->any())<div class="rx-flash rx-flash--err" role="alert">{{ $errors->first() }}</div>@endif

    {{-- 1. Resident (changing it reloads the page with their medicines) --}}
    @unless($editing)
        <form method="GET" action="{{ route($side . '.pharmacy.create') }}" class="rx-card"><div class="rx-card-h"><h2>1 · Resident</h2></div><div class="rx-card-b">
            <input type="hidden" name="mode" value="{{ $mode }}">
            <label for="cl" class="kc-sr-only">Resident</label>
            <select id="cl" name="client_id" class="rx-input" onchange="this.form.submit()" required>
                <option value="">Choose the resident…</option>
                @foreach($residents as $r)<option value="{{ $r->id }}" @selected($client?->id === $r->id)>{{ $r->name }}{{ $r->room ? ' · Room ' . $r->room : '' }}</option>@endforeach
            </select>
            <noscript><button class="rx-btn rx-btn--ghost rx-btn--sm" style="margin-top:6px">Load</button></noscript>
        </div></form>
    @endunless

    @if($client)
    <form method="POST" action="{{ $editing ? route('provider.pharmacy.update', $o->id) : route($side . '.pharmacy.store') }}">
        @csrf
        @if($editing) @method('PUT') @endif
        <input type="hidden" name="client_id" value="{{ $client->id }}">

        <div class="rx-allergy">⚠ Allergies for {{ $client->name }}: {{ trim((string) $client->allergies) ?: 'none recorded — confirm before prescribing' }}</div>

        <section class="rx-card"><div class="rx-card-h"><h2>{{ $editing ? 'What' : '2 · What is needed' }}</h2></div><div class="rx-card-b">
            @unless($editing)
                <fieldset style="border:0;padding:0;margin:0 0 12px"><legend class="kc-sr-only">Type of order</legend>
                    <div style="display:flex;gap:8px;flex-wrap:wrap">
                        @foreach($types as $k => $label)
                            <label class="rx-btn rx-btn--ghost rx-btn--sm" style="cursor:pointer"><input type="radio" name="order_type" value="{{ $k }}" @checked(old('order_type', $mode) === $k) onchange="rxType(this.value)"> {{ $label }}</label>
                        @endforeach
                    </div>
                </fieldset>
            @endunless

            <div class="rx-field" id="medpick" @if(! in_array(old('order_type', $mode), ['refill', 'change', 'discontinue'], true)) hidden @endif>
                <label for="mid">Which current medicine?</label>
                <select id="mid" name="medication_id" class="rx-input" onchange="rxPick(this)">
                    <option value="">Choose from {{ $client->name }}'s medicines…</option>
                    @foreach($meds as $m)
                        <option value="{{ $m->id }}" data-name="{{ $m->medication_name }}" data-dose="{{ $m->dose }}" data-freq="{{ $m->frequency }}" data-route="{{ $m->route }}" data-sig="{{ $m->instructions }}" data-prn="{{ $m->is_prn ? 1 : 0 }}" data-ctrl="{{ $m->is_controlled ? 1 : 0 }}"
                            @selected((int) old('medication_id', $o?->medication_id ?? $med?->id) === $m->id)>{{ $m->medication_name }} {{ $m->dose }}{{ $m->stock_on_hand !== null ? ' · ' . $m->stock_on_hand . ' left' : '' }}</option>
                    @endforeach
                </select>
            </div>

            <div class="rx-form-grid">
                <div class="rx-field" style="grid-column:1/-1"><label for="mn">Medicine name *</label><input id="mn" name="medication_name" class="rx-input" required maxlength="255" list="drugs" value="{{ $v('medication_name', $med?->medication_name) }}" placeholder="e.g. Metformin"></div>
                <div class="rx-field"><label for="ds">Strength / dose</label><input id="ds" name="dosage" class="rx-input" maxlength="255" value="{{ $v('dosage', $med?->dose) }}" placeholder="500 mg"></div>
                <div class="rx-field"><label for="ro">Route</label><input id="ro" name="route" class="rx-input" maxlength="100" list="routes" value="{{ $v('route', $med?->route) }}" placeholder="By mouth"></div>
                <div class="rx-field"><label for="fq">How often</label><input id="fq" name="frequency" class="rx-input" maxlength="255" list="freqs" value="{{ $v('frequency', $med?->frequency) }}" placeholder="Twice daily with meals"></div>
                <div class="rx-field"><label for="qt">Quantity</label><input id="qt" type="number" name="quantity" min="0" max="100000" class="rx-input" value="{{ $v('quantity') }}" placeholder="60"></div>
                <div class="rx-field"><label for="dsu">Days supply</label><input id="dsu" type="number" name="days_supply" min="1" max="365" class="rx-input" value="{{ $v('days_supply', 30) }}"></div>
                @if($isProv)<div class="rx-field"><label for="rf">Refills</label><input id="rf" type="number" name="refills" min="0" max="11" class="rx-input" value="{{ $v('refills', 0) }}"></div>@endif
                <div class="rx-field" style="grid-column:1/-1"><label for="si">Directions (sig)</label><textarea id="si" name="instructions" class="rx-input" rows="2" maxlength="2000" placeholder="Take 1 tablet by mouth twice daily with food">{{ $v('instructions', $med?->instructions) }}</textarea></div>
                <div class="rx-field" style="grid-column:1/-1"><label for="ind">Reason (diagnosis)</label><input id="ind" name="indication" class="rx-input" maxlength="255" value="{{ $v('indication') }}" placeholder="Type 2 diabetes"></div>
            </div>
            <label class="rx-check"><input type="hidden" name="is_prn" value="0"><input type="checkbox" id="prn" name="is_prn" value="1" @checked($v('is_prn', $med?->is_prn))> As needed (PRN)</label>
            <label class="rx-check"><input type="hidden" name="is_controlled" value="0"><input type="checkbox" id="ctrl" name="is_controlled" value="1" @checked($v('is_controlled', $med?->is_controlled))> Controlled medicine (schedule II–V)</label>
            @if($isProv)<label class="rx-check"><input type="hidden" name="dispense_as_written" value="0"><input type="checkbox" name="dispense_as_written" value="1" @checked($v('dispense_as_written'))> Dispense as written (no generic)</label>@endif
        </div></section>

        <section class="rx-card"><div class="rx-card-h"><h2>{{ $editing ? 'Pharmacy and notes' : '3 · Pharmacy and notes' }}</h2></div><div class="rx-card-b">
            @if(! $isProv && ! $editing)
                <fieldset class="rx-field" style="border:0;padding:0"><legend style="font-size:13px;font-weight:800;color:#13315c;margin-bottom:4px">Send this request to</legend>
                    <label class="rx-check"><input type="radio" name="route_to" value="provider" @checked(old('route_to', $hasProvider ? 'provider' : 'pharmacy') === 'provider') @disabled(! $hasProvider)> The provider first (needed for a new medicine or a change){{ $hasProvider ? '' : ' — this home has no KassCare provider yet' }}</label>
                    <label class="rx-check"><input type="radio" name="route_to" value="pharmacy" @checked(old('route_to', $hasProvider ? 'provider' : 'pharmacy') === 'pharmacy')> Straight to the pharmacy (refill of a current prescription)</label>
                </fieldset>
            @endif
            <div class="rx-field"><label for="pid">Pharmacy</label>
                <select id="pid" name="pharmacy_id" class="rx-input">
                    <option value="">{{ $o?->pharmacy_name ?? ($client->pharmacy ?: 'Choose or type below…') }}</option>
                    @foreach($pharmacies->where('facility_id', $client->facility_id) as $p)<option value="{{ $p->id }}" @selected((int) old('pharmacy_id', $o?->pharmacy_id ?? ($p->is_default ? $p->id : 0)) === $p->id)>{{ $p->name }}{{ $p->is_default ? ' ★ usual' : '' }}</option>@endforeach
                </select>
                @if($pharmacies->where('facility_id', $client->facility_id)->isEmpty())
                    <p class="rx-mute" style="margin:4px 0 0">No pharmacies saved for this home yet{{ $isProv ? '' : '' }}. Type one below{{ $isProv ? '' : ', or add your usual pharmacy under "Our pharmacies"' }}.</p>
                    <div class="rx-form-grid" style="margin-top:8px">
                        <div class="rx-field"><label for="pn">Pharmacy name</label><input id="pn" name="pharmacy_name" class="rx-input" maxlength="255" value="{{ old('pharmacy_name', $client->pharmacy) }}"></div>
                        <div class="rx-field"><label for="pe">Pharmacy email</label><input id="pe" type="email" name="pharmacy_email" class="rx-input" maxlength="255" value="{{ old('pharmacy_email') }}"></div>
                        <div class="rx-field"><label for="pp">Phone</label><input id="pp" name="pharmacy_phone" class="rx-input" maxlength="50" value="{{ old('pharmacy_phone') }}"></div>
                        <div class="rx-field"><label for="pf">Fax</label><input id="pf" name="pharmacy_fax" class="rx-input" maxlength="50" value="{{ old('pharmacy_fax') }}"></div>
                    </div>
                @endif
            </div>
            <div class="rx-field"><label for="rq">{{ $isProv ? 'Note for the home or pharmacy' : 'Why is this needed?' }}</label><textarea id="rq" name="request_note" class="rx-input" rows="2" maxlength="2000" placeholder="{{ $isProv ? 'Optional' : 'e.g. 4 tablets left; pharmacy says no refills remain' }}">{{ old('request_note') }}</textarea></div>
            @if($isProv)
                <div style="background:#f3f8ff;border:1px solid #b8d1f3;border-radius:10px;padding:12px 14px;margin-top:6px">
                    <label class="rx-check" style="margin:0"><input type="checkbox" name="sign" value="1" required> I, {{ auth()->user()->name }}{{ auth()->user()->npi ? ' (NPI ' . auth()->user()->npi . ')' : '' }}, have checked the allergies and current medicines and sign this prescription electronically.</label>
                </div>
            @endif
        </div></section>

        <div style="display:flex;gap:10px;flex-wrap:wrap">
            <button class="rx-btn rx-btn--primary" type="submit">{{ $isProv ? 'Sign prescription' : 'Send request' }}</button>
            <a class="rx-btn rx-btn--ghost" href="{{ route($side . '.pharmacy.index') }}">Cancel</a>
        </div>
    </form>
    @endif

    <datalist id="routes"><option value="By mouth"><option value="Under the tongue"><option value="On the skin"><option value="Inhaled"><option value="Eye drops"><option value="Ear drops"><option value="Injection (under the skin)"><option value="Rectal"><option value="Through G-tube"></datalist>
    <datalist id="freqs"><option value="Once daily"><option value="Twice daily"><option value="Three times daily"><option value="Four times daily"><option value="At bedtime"><option value="Every 4 hours as needed"><option value="Every 6 hours as needed"><option value="Once weekly"></datalist>
    <datalist id="drugs">@foreach(['Acetaminophen','Amlodipine','Atorvastatin','Carbidopa-Levodopa','Donepezil','Furosemide','Gabapentin','Hydrochlorothiazide','Insulin glargine','Levothyroxine','Lisinopril','Losartan','Memantine','Metformin','Metoprolol','Omeprazole','Pantoprazole','Polyethylene glycol','Quetiapine','Sertraline','Senna','Tamsulosin','Trazodone','Vitamin D3','Warfarin','Apixaban'] as $d)<option value="{{ $d }}">@endforeach</datalist>
</div>
<script>
function rxType(t){ var p=document.getElementById('medpick'); if(p){ p.hidden = !['refill','change','discontinue'].includes(t); } }
function rxPick(sel){ var o=sel.options[sel.selectedIndex]; if(!o||!o.value) return;
  var set=function(id,v){ var e=document.getElementById(id); if(e && v!==undefined && v!==null) e.value=v; };
  set('mn',o.dataset.name); set('ds',o.dataset.dose); set('fq',o.dataset.freq); set('ro',o.dataset.route); set('si',o.dataset.sig);
  document.getElementById('prn').checked = o.dataset.prn==='1'; document.getElementById('ctrl').checked = o.dataset.ctrl==='1'; }
</script>
@endsection
