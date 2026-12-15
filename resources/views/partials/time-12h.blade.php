{{-- Hour + minute + AM/PM, the same on every computer and phone.
     Params: $name, $label, $value ("H:i" or null), $dark (bool). --}}
@php
    $v = old($name, $value ?? null);
    $h24 = $v ? (int) substr($v, 0, 2) : null;
    $min = $v ? (int) substr($v, 3, 2) : 0;
    $hh = $h24 === null ? '' : ($h24 % 12 ?: 12);
    $ap = $h24 !== null && $h24 >= 12 ? 'PM' : 'AM';
    $mins = collect(range(0, 55, 5))->push($min)->unique()->sort()->values();
    $cls = ($dark ?? false)
        ? 'rounded-xl border border-slate-700 bg-slate-950 px-3 py-3 text-white'
        : 'rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-slate-900';
@endphp
<fieldset style="border:0;padding:0;margin:0;min-width:0">
    <legend class="block text-sm font-semibold {{ ($dark ?? false) ? 'text-slate-300' : 'text-slate-700' }} mb-2" style="padding:0">{{ $label }}</legend>
    <div style="display:flex;gap:6px;align-items:center">
        <select name="{{ $name }}_h" id="{{ $name }}_h" aria-label="{{ $label }} hour" class="{{ $cls }}" style="flex:1;min-width:64px" data-time="{{ $name }}">
            <option value="">--</option>
            @foreach(range(1, 12) as $i)<option value="{{ $i }}" @selected($hh === $i)>{{ $i }}</option>@endforeach
        </select>
        <span aria-hidden="true" style="font-weight:800">:</span>
        <select name="{{ $name }}_m" aria-label="{{ $label }} minutes" class="{{ $cls }}" style="flex:1;min-width:64px" data-time="{{ $name }}">
            @foreach($mins as $i)<option value="{{ $i }}" @selected($min === $i)>{{ sprintf('%02d', $i) }}</option>@endforeach
        </select>
        <select name="{{ $name }}_ap" aria-label="{{ $label }} AM or PM" class="{{ $cls }}" style="flex:1;min-width:70px;font-weight:700" data-time="{{ $name }}">
            <option value="AM" @selected($ap === 'AM')>AM</option>
            <option value="PM" @selected($ap === 'PM')>PM</option>
        </select>
    </div>
</fieldset>
