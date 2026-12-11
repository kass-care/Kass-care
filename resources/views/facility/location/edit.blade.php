@extends('layouts.app')

@section('content')
@php $feet = (int) round(($facility->allowed_radius_meters ?: 150) * 3.28084); @endphp
<div class="kc-page">
    <div class="kc-page-head">
        <div>
            <h1>Home location</h1>
            <p class="kc-hint">KassCare compares each caregiver check-in and check-out with this spot. Visits away from the home, or with no location, are flagged for you to review. Caregivers are never blocked from working.</p>
        </div>
    </div>

    <div class="kc-grid kc-grid--2-1">
        <form method="POST" action="{{ route('facility.location.update') }}" class="kc-card">
            @csrf
            @method('PUT')
            <div class="kc-card-head"><h2>{{ $facility->name }}</h2></div>
            <div class="kc-form">
                @if(!$facility->latitude)
                    <div class="kc-callout" style="margin-bottom:14px"><b>Not set yet.</b> The easiest way: stand inside the home with your phone, open this page, and tap <b>Use my current location</b>.</div>
                @endif
                <div class="kc-field">
                    <label for="address">Address</label>
                    <input id="address" name="address" class="kc-input" maxlength="255" value="{{ old('address', $facility->address) }}">
                </div>
                <button type="button" class="kc-btn kc-btn--ghost" id="kc-here" style="margin-bottom:14px">📍 Use my current location</button>
                <p class="kc-hint" id="kc-here-msg" role="status"></p>
                <div class="kc-form-grid" style="grid-template-columns:1fr 1fr">
                    <div class="kc-field">
                        <label for="latitude">Latitude</label>
                        <input id="latitude" name="latitude" class="kc-input" inputmode="decimal" value="{{ old('latitude', $facility->latitude) }}">
                        @error('latitude')<p class="kc-field-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="kc-field">
                        <label for="longitude">Longitude</label>
                        <input id="longitude" name="longitude" class="kc-input" inputmode="decimal" value="{{ old('longitude', $facility->longitude) }}">
                    </div>
                </div>
                <div class="kc-field">
                    <label for="radius_feet">Allowed distance from the home (feet)</label>
                    <input id="radius_feet" name="radius_feet" type="number" min="100" max="3000" class="kc-input" value="{{ old('radius_feet', $feet) }}">
                    <p class="kc-hint">500 feet works for most homes. Phone GPS can be off by a few hundred feet indoors.</p>
                </div>
                <button class="kc-btn kc-btn--primary" type="submit">Save location</button>
            </div>
        </form>

        <div class="kc-card">
            <div class="kc-card-head"><h2>Recent visits to review</h2></div>
            @forelse($recent as $v)
                <div style="padding:10px 20px;border-top:1px solid var(--kc-line)">
                    <b>{{ $v->client?->name ?? 'Resident' }}</b> · {{ \Illuminate\Support\Carbon::parse($v->visit_date)->format('M j') }}
                    <div class="kc-list-sub">In: {{ \App\Support\Geo::label($v->check_in_location_status, $v->check_in_distance_m) }} · Out: {{ \App\Support\Geo::label($v->check_out_location_status, $v->check_out_distance_m) }}</div>
                </div>
            @empty
                <div class="kc-empty">Nothing to review. 👍</div>
            @endforelse
        </div>
    </div>
</div>
<script>
document.getElementById('kc-here').addEventListener('click', function () {
    var msg = document.getElementById('kc-here-msg');
    if (!navigator.geolocation) { msg.textContent = 'This browser cannot share location. Type the numbers instead.'; return; }
    msg.textContent = 'Finding you…';
    navigator.geolocation.getCurrentPosition(function (p) {
        document.getElementById('latitude').value = p.coords.latitude.toFixed(7);
        document.getElementById('longitude').value = p.coords.longitude.toFixed(7);
        msg.textContent = 'Got it (accurate to about ' + Math.round(p.coords.accuracy * 3.28) + ' feet). Now tap Save location.';
    }, function () { msg.textContent = 'Location was not shared. Allow location for this site, or type the numbers.'; }, { enableHighAccuracy: true, timeout: 15000 });
});
</script>
@endsection
