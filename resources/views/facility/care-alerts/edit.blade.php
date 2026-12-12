@extends('layouts.app')

@section('content')
<div class="kc-page">
    <div class="kc-page-head">
        <div>
            <h1>Missed-care alerts</h1>
            <p class="kc-hint">KassCare checks every 5 minutes. If a caregiver has not checked in to a visit, or a medication was not signed on time, you get an alert in the app, an email, and a text.</p>
        </div>
    </div>

    @if($errors->any())<div class="kc-flash kc-flash--err" role="alert" style="margin-bottom:14px">{{ $errors->first() }}</div>@endif

    <div class="kc-grid kc-grid--2-1">
        <form method="POST" action="{{ route('facility.care-alerts.update') }}" class="kc-card" style="padding:20px">
            @csrf @method('PUT')

            <label class="kc-check" style="display:flex;gap:10px;align-items:center;font-weight:700;margin-bottom:16px">
                <input type="hidden" name="enabled" value="0">
                <input type="checkbox" name="enabled" value="1" @checked(old('enabled', $settings['enabled']))> Turn on missed-care alerts
            </label>

            <h2 style="font-size:18px;margin:8px 0">Visits</h2>
            <div class="kc-field">
                <label for="late_minutes">A visit is late when nobody has checked in this many minutes after its start time</label>
                <input id="late_minutes" type="number" min="5" max="240" name="late_minutes" class="kc-input" value="{{ old('late_minutes', $settings['late_minutes']) }}" style="max-width:140px">
                <p class="kc-hint">Only visits with a start time are checked.</p>
            </div>

            <h2 style="font-size:18px;margin:20px 0 8px">Medication pass times</h2>
            <p class="kc-hint" style="margin-top:0">When each eMAR time is due in your home.</p>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:12px">
                @foreach($settings['med_times'] as $slot => $at)
                    <div class="kc-field">
                        <label for="t-{{ $slot }}">{{ $slot }}</label>
                        <input id="t-{{ $slot }}" type="time" name="med_times[{{ $slot }}]" class="kc-input" value="{{ old("med_times.$slot", $at) }}">
                    </div>
                @endforeach
            </div>
            <div class="kc-field">
                <label for="med_grace_minutes">A dose is missed when it is not signed this many minutes after its pass time</label>
                <input id="med_grace_minutes" type="number" min="15" max="240" name="med_grace_minutes" class="kc-input" value="{{ old('med_grace_minutes', $settings['med_grace_minutes']) }}" style="max-width:140px">
                <p class="kc-hint">"As needed" (PRN) medicines are never flagged. Homes that have not used the eMAR in the last 2 weeks are not checked.</p>
            </div>

            <h2 style="font-size:18px;margin:20px 0 8px">Where alerts go</h2>
            <label style="display:flex;gap:10px;align-items:center;margin-bottom:8px">
                <input type="hidden" name="emails" value="0">
                <input type="checkbox" name="emails" value="1" @checked(old('emails', $settings['emails']))> Email the home's owners
            </label>
            <div class="kc-field">
                <label for="alert_email">Also email (optional, for example your manager)</label>
                <input id="alert_email" type="email" name="alert_email" class="kc-input" value="{{ old('alert_email', $settings['alert_email']) }}">
            </div>
            <label style="display:flex;gap:10px;align-items:center;margin:12px 0 8px">
                <input type="hidden" name="texts" value="0">
                <input type="checkbox" name="texts" value="1" @checked(old('texts', $settings['texts']))> Send a text message
            </label>
            <div class="kc-field">
                <label for="alert_phone">Mobile number for texts</label>
                <input id="alert_phone" type="tel" name="alert_phone" class="kc-input" value="{{ old('alert_phone', $settings['alert_phone']) }}" placeholder="(206) 555-0100">
                @unless($smsReady)<p class="kc-hint">Texting is being set up for KassCare. Until then, alerts come by email and in the app.</p>@endunless
            </div>
            <p class="kc-hint">For privacy, emails and texts only say how many things need attention. Names and details are shown inside KassCare.</p>

            <div style="display:flex;gap:10px;margin-top:16px;flex-wrap:wrap">
                <button class="kc-btn kc-btn--primary" type="submit">Save settings</button>
            </div>
        </form>

        <div>
            <div class="kc-card" style="padding:20px;margin-bottom:16px">
                <h2 style="font-size:18px;margin:0 0 8px">Test it</h2>
                <p class="kc-hint">Send yourself a sample alert to check it arrives.</p>
                <form method="POST" action="{{ route('facility.care-alerts.test') }}">@csrf<button class="kc-btn kc-btn--ghost" type="submit">Send a test alert</button></form>
            </div>
            <div class="kc-card">
                <div class="kc-card-head"><h2>Recent alerts</h2><a href="{{ route('alerts.index') }}">All alerts</a></div>
                @forelse($recent as $a)
                    <div style="padding:12px 20px;border-top:1px solid var(--kc-line)">
                        <b>{{ $a->title }}</b>
                        <div class="kc-list-sub">{{ $a->created_at?->timezone(config('app.local_timezone'))->format('M j, g:i A') }}</div>
                    </div>
                @empty
                    <div class="kc-empty">No missed care yet.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
