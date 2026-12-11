@extends('layouts.app')

@section('content')
<div class="kc-page">
    <div class="kc-page-head">
        <div>
            <h1>Add a caregiver</h1>
            <p class="kc-hint">They will use KassCare on their phone to see visits, check in and out, log care and give medications.</p>
        </div>
        <a class="kc-btn kc-btn--ghost" href="{{ route('facility.caregivers.index') }}">Back to caregivers</a>
    </div>

    <form method="POST" action="{{ route('facility.caregivers.store') }}" class="kc-card" style="max-width:760px">
        @csrf
        <div class="kc-card-head"><h2>Caregiver details</h2></div>
        <div class="kc-form">
            <div class="kc-form-grid" style="grid-template-columns:1fr 1fr">
                <div class="kc-field">
                    <label for="name">Full name</label>
                    <input id="name" name="name" class="kc-input" required maxlength="255" value="{{ old('name') }}" autocomplete="off">
                    @error('name')<p class="kc-field-error">{{ $message }}</p>@enderror
                </div>
                <div class="kc-field">
                    <label for="email">Email</label>
                    <input id="email" type="email" name="email" class="kc-input" required maxlength="255" value="{{ old('email') }}" autocomplete="off">
                    @error('email')<p class="kc-field-error">{{ $message }}</p>@enderror
                </div>
                <div class="kc-field">
                    <label for="phone">Mobile phone <span class="kc-hint">(optional)</span></label>
                    <input id="phone" name="phone" class="kc-input" maxlength="50" value="{{ old('phone') }}" inputmode="tel">
                </div>
                <div class="kc-field">
                    <label for="position">Role <span class="kc-hint">(optional)</span></label>
                    <input id="position" name="position" class="kc-input" maxlength="100" value="{{ old('position') }}" placeholder="Caregiver, Resident manager, Night staff…">
                </div>
            </div>

            <fieldset class="kc-field" style="border:0;padding:0;margin:8px 0 0">
                <legend style="font-weight:700;color:var(--kc-ink);margin-bottom:8px">How should they get into KassCare?</legend>
                <label class="kc-choice" style="display:flex;gap:10px;align-items:flex-start;margin-bottom:10px">
                    <input type="radio" name="setup" value="invite" @checked(old('setup', 'invite') === 'invite') onchange="document.getElementById('pw').hidden=true">
                    <span><b>Email them an invite</b> (recommended)<br><span class="kc-hint">They get an email and choose their own password. You never see it.</span></span>
                </label>
                <label class="kc-choice" style="display:flex;gap:10px;align-items:flex-start">
                    <input type="radio" name="setup" value="password" @checked(old('setup') === 'password') onchange="document.getElementById('pw').hidden=false">
                    <span><b>I'll set a password now</b><br><span class="kc-hint">For staff without email access. Share it privately, never by group chat.</span></span>
                </label>
            </fieldset>

            <div id="pw" class="kc-form-grid" style="grid-template-columns:1fr 1fr" @if(old('setup') !== 'password') hidden @endif>
                <div class="kc-field">
                    <label for="password">Password</label>
                    <input id="password" type="password" name="password" class="kc-input" minlength="8" autocomplete="new-password">
                    @error('password')<p class="kc-field-error">{{ $message }}</p>@enderror
                </div>
                <div class="kc-field">
                    <label for="password_confirmation">Type it again</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" class="kc-input" minlength="8" autocomplete="new-password">
                </div>
            </div>

            <button type="submit" class="kc-btn kc-btn--primary">Add caregiver</button>
        </div>
    </form>
</div>
@endsection
