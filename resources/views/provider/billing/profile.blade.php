@extends('layouts.app')

@section('title', 'Billing profile')

@section('content')
<div class="kc-page">
    <div class="kc-page-head">
        <div>
            <h1>Billing profile</h1>
            <p>The details insurers need to pay you. They go on every claim you send.</p>
        </div>
        <a class="kc-btn kc-btn--ghost" href="{{ route('provider.billing.home') }}">Back to billing</a>
    </div>

    <form method="POST" action="{{ route('provider.billing.profile.update') }}" class="kc-grid kc-grid--2-1">
        @csrf
        @method('PUT')

        <section class="kc-card">
            <div class="kc-card-head"><h2>Who is billing</h2></div>
            <div class="kc-form">
                <div class="kc-field">
                    <label for="billing_name">Name on claims (you or your practice)</label>
                    <input id="billing_name" name="billing_name" class="kc-input" required maxlength="120" value="{{ old('billing_name', $user->billing_name ?? $user->name) }}">
                    @error('billing_name')<p class="kc-field-error">{{ $message }}</p>@enderror
                </div>
                <div class="kc-field">
                    <label for="npi">NPI (10 digits)</label>
                    <input id="npi" name="npi" class="kc-input" required inputmode="numeric" maxlength="10" value="{{ old('npi', $user->npi) }}">
                    <p class="kc-hint">Find it on the NPPES NPI Registry. KassCare checks the last digit to catch typing mistakes.</p>
                    @error('npi')<p class="kc-field-error">{{ $message }}</p>@enderror
                </div>
                <div class="kc-field">
                    <label for="taxonomy_code">Taxonomy code (optional)</label>
                    <input id="taxonomy_code" name="taxonomy_code" class="kc-input" maxlength="10" value="{{ old('taxonomy_code', $user->taxonomy_code) }}" placeholder="e.g. 363LF0000X">
                    @error('taxonomy_code')<p class="kc-field-error">{{ $message }}</p>@enderror
                </div>
                <div class="kc-field">
                    <label for="tax_id">Tax ID (EIN)</label>
                    <input id="tax_id" name="tax_id" class="kc-input" inputmode="numeric" maxlength="10" autocomplete="off"
                           placeholder="{{ $hasTaxId ? 'Saved, ends in ' . $taxIdLast4 . '. Type a new one only to change it' : '12-3456789' }}">
                    <p class="kc-hint">Stored encrypted and never shown in full.</p>
                    @error('tax_id')<p class="kc-field-error">{{ $message }}</p>@enderror
                </div>
                <div class="kc-field">
                    <label for="billing_address">Billing street address</label>
                    <input id="billing_address" name="billing_address" class="kc-input" required maxlength="160" value="{{ old('billing_address', $user->billing_address) }}">
                    @error('billing_address')<p class="kc-field-error">{{ $message }}</p>@enderror
                </div>
                <div class="kc-form-grid" style="display:grid;grid-template-columns:2fr 1fr 1fr;gap:12px">
                    <div class="kc-field">
                        <label for="billing_city">City</label>
                        <input id="billing_city" name="billing_city" class="kc-input" required maxlength="80" value="{{ old('billing_city', $user->billing_city) }}">
                        @error('billing_city')<p class="kc-field-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="kc-field">
                        <label for="billing_state">State</label>
                        <input id="billing_state" name="billing_state" class="kc-input" required maxlength="2" value="{{ old('billing_state', $user->billing_state) }}" placeholder="WA">
                        @error('billing_state')<p class="kc-field-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="kc-field">
                        <label for="billing_zip">ZIP</label>
                        <input id="billing_zip" name="billing_zip" class="kc-input" required maxlength="10" value="{{ old('billing_zip', $user->billing_zip) }}">
                        @error('billing_zip')<p class="kc-field-error">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>
        </section>

        <section class="kc-card">
            <div class="kc-card-head"><h2>Your fees</h2></div>
            <div class="kc-form">
                <p class="kc-hint">What you bill for each home or residence visit code. Use your contracted rates.</p>
                @foreach($codes as $code => $label)
                    <div class="kc-field">
                        <label for="fee_{{ $code }}">{{ $code }} · {{ $label }}</label>
                        <input id="fee_{{ $code }}" name="fees[{{ $code }}]" class="kc-input" inputmode="decimal" placeholder="$0.00"
                               value="{{ old('fees.' . $code, $fees[$code] ?? '') }}">
                        @error('fees.' . $code)<p class="kc-field-error">{{ $message }}</p>@enderror
                    </div>
                @endforeach
            </div>
        </section>

        <div style="grid-column:1/-1">
            <button type="submit" class="kc-btn kc-btn--primary">Save billing profile</button>
        </div>
    </form>
</div>
@endsection
