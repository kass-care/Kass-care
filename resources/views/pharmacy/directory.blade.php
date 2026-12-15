@extends('layouts.app')

@section('content')
@include('pharmacy._style')
@php
    $fields = function ($p = null) {
        $id = $p?->id ?? 'new';
        $f = fn ($n, $label, $type = 'text', $extra = '') => '<div class="rx-field"><label for="' . $n . '-' . $id . '">' . e($label) . '</label><input id="' . $n . '-' . $id . '" type="' . $type . '" name="' . $n . '" class="rx-input" value="' . e(old($n, $p?->{$n})) . '" ' . $extra . '></div>';
        return '<div class="rx-form-grid">' . $f('name', 'Pharmacy name *', 'text', 'required maxlength="255"') . $f('phone', 'Phone') . $f('fax', 'Fax') . $f('email', 'Email (for secure links)', 'email')
            . $f('address', 'Street') . $f('city', 'City') . $f('state', 'State', 'text', 'maxlength="2"') . $f('zip', 'ZIP') . $f('ncpdp_id', 'NCPDP ID (optional)') . '</div>'
            . '<label class="rx-check"><input type="hidden" name="is_default" value="0"><input type="checkbox" name="is_default" value="1" ' . ($p?->is_default ? 'checked' : '') . '> Our usual pharmacy</label>';
    };
@endphp
<div class="kc-page rx" style="max-width:980px">
    <div class="rx-band">
        <div>
            <div class="rx-eyebrow">KassCare · Pharmacy center</div>
            <h1>Our pharmacies</h1>
            <p>Save the pharmacies you use once. Orders fill in their phone, fax and email by themselves.</p>
        </div>
        <a class="rx-btn rx-btn--white" href="{{ route('facility.pharmacy.index') }}">Pharmacy orders</a>
    </div>
    @if(session('success'))<div class="rx-flash rx-flash--ok" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="rx-flash rx-flash--err" role="alert">{{ $errors->first() }}</div>@endif

    @foreach($pharmacies as $p)
        <details class="rx-card">
            <summary class="rx-row" style="cursor:pointer;border:0">
                <div style="flex:1"><b>{{ $p->name }}</b> @if($p->is_default)<span class="rx-chip rx-chip--teal">Usual</span>@endif
                    <div class="rx-mute">{{ collect([$p->phone ? 'Phone ' . $p->phone : null, $p->fax ? 'Fax ' . $p->fax : null, $p->email])->filter()->implode(' · ') ?: 'No contact details yet' }}</div></div>
                <span class="rx-btn rx-btn--ghost rx-btn--sm">Edit</span>
            </summary>
            <div class="rx-card-b">
                <form method="POST" action="{{ route('facility.pharmacies.update', $p->id) }}">@csrf @method('PUT')
                    {!! $fields($p) !!}
                    <button class="rx-btn rx-btn--primary rx-btn--sm" type="submit">Save</button>
                </form>
                <form method="POST" action="{{ route('facility.pharmacies.destroy', $p->id) }}" style="margin-top:8px" onsubmit="return confirm('Remove {{ e($p->name) }} from your list?')">@csrf @method('DELETE')
                    <button class="rx-btn rx-btn--danger rx-btn--sm" type="submit">Remove</button>
                </form>
            </div>
        </details>
    @endforeach

    <section class="rx-card"><div class="rx-card-h"><h2>Add a pharmacy</h2></div><div class="rx-card-b">
        <form method="POST" action="{{ route('facility.pharmacies.store') }}">@csrf
            {!! $fields() !!}
            <button class="rx-btn rx-btn--primary" type="submit">Add pharmacy</button>
        </form>
    </div></section>
</div>
@endsection
