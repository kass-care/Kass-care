@extends('layouts.app')

@section('content')
<div class="kc-page">
    <div class="kc-page-head">
        <div>
            <h1>Home details: {{ $client->name }}</h1>
            <p class="kc-hint">For clients who live in their own home. Caregivers see the address and directions, and check-ins are compared with this location.</p>
        </div>
        <a class="kc-btn kc-btn--ghost" href="{{ route('facility.patients.show', $client->id) }}">Back to client</a>
    </div>
    <form method="POST" action="{{ route('facility.agency.client-home.update', $client->id) }}" class="kc-card" style="max-width:860px">
        @csrf
        @method('PUT')
        <div class="kc-card-head"><h2>Address</h2></div>
        <div class="kc-form">
            <div class="kc-field"><label for="address">Street address</label><input id="address" name="address" class="kc-input" maxlength="255" value="{{ old('address', $client->address) }}"></div>
            <div class="kc-form-grid" style="grid-template-columns:2fr 1fr 1fr">
                <div class="kc-field"><label for="city">City</label><input id="city" name="city" class="kc-input" maxlength="120" value="{{ old('city', $client->city) }}"></div>
                <div class="kc-field"><label for="state">State</label><input id="state" name="state" class="kc-input" maxlength="2" value="{{ old('state', $client->state ?? 'WA') }}">@error('state')<p class="kc-field-error">{{ $message }}</p>@enderror</div>
                <div class="kc-field"><label for="zip">ZIP</label><input id="zip" name="zip" class="kc-input" maxlength="10" inputmode="numeric" value="{{ old('zip', $client->zip) }}"></div>
            </div>
            <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:10px">
                <button type="button" class="kc-btn kc-btn--ghost" id="kc-find">🔎 Find this address on the map</button>
                <button type="button" class="kc-btn kc-btn--ghost" id="kc-here">📍 I'm at the client's home now</button>
            </div>
            <p class="kc-hint" id="kc-msg" role="status"></p>
            <div class="kc-form-grid" style="grid-template-columns:1fr 1fr">
                <div class="kc-field"><label for="home_latitude">Latitude</label><input id="home_latitude" name="home_latitude" class="kc-input" inputmode="decimal" value="{{ old('home_latitude', $client->home_latitude) }}">@error('home_latitude')<p class="kc-field-error">{{ $message }}</p>@enderror</div>
                <div class="kc-field"><label for="home_longitude">Longitude</label><input id="home_longitude" name="home_longitude" class="kc-input" inputmode="decimal" value="{{ old('home_longitude', $client->home_longitude) }}"></div>
            </div>
            <div class="kc-form-grid" style="grid-template-columns:1fr 1fr">
                <div class="kc-field"><label for="phone">Client phone</label><input id="phone" name="phone" class="kc-input" maxlength="40" inputmode="tel" value="{{ old('phone', $client->phone) }}"></div>
                <div class="kc-field"><label for="medicaid_id">ProviderOne (Medicaid) client ID</label><input id="medicaid_id" name="medicaid_id" class="kc-input" maxlength="40" value="{{ old('medicaid_id', $client->medicaid_id) }}"><p class="kc-hint">Needed on the EVV export for Medicaid clients.</p></div>
            </div>
            <div class="kc-field"><label for="home_notes">Notes for caregivers</label><input id="home_notes" name="home_notes" class="kc-input" maxlength="500" placeholder="Parking, which door, pets, key box (never write the code itself)" value="{{ old('home_notes', $client->home_notes) }}"></div>
            <button class="kc-btn kc-btn--primary" type="submit">Save home details</button>
        </div>
    </form>
</div>
<script>
(function () {
    var msg = document.getElementById('kc-msg');
    function set(lat, lng, note) {
        document.getElementById('home_latitude').value = Number(lat).toFixed(7);
        document.getElementById('home_longitude').value = Number(lng).toFixed(7);
        msg.textContent = note + ' Now tap Save home details.';
    }
    document.getElementById('kc-find').addEventListener('click', function () {
        var q = ['address', 'city', 'state', 'zip'].map(function (id) { return document.getElementById(id).value.trim(); }).filter(Boolean).join(', ');
        if (!q) { msg.textContent = 'Type the address first.'; return; }
        msg.textContent = 'Looking it up…';
        fetch('https://nominatim.openstreetmap.org/search?format=json&limit=1&countrycodes=us&q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (d) { if (d && d[0]) { set(d[0].lat, d[0].lon, 'Found: ' + d[0].display_name + '.'); } else { msg.textContent = 'Address not found. Check it, or use "I\'m at the client\'s home now" when you visit.'; } })
            .catch(function () { msg.textContent = 'Could not look it up right now. Try again, or use your location when you visit.'; });
    });
    document.getElementById('kc-here').addEventListener('click', function () {
        if (!navigator.geolocation) { msg.textContent = 'This browser cannot share location.'; return; }
        msg.textContent = 'Finding you…';
        navigator.geolocation.getCurrentPosition(function (p) { set(p.coords.latitude, p.coords.longitude, 'Got your location (about ' + Math.round(p.coords.accuracy * 3.28) + ' ft).'); },
            function () { msg.textContent = 'Location was not shared. Allow location for this site and try again.'; }, { enableHighAccuracy: true, timeout: 15000 });
    });
})();
</script>
@endsection
