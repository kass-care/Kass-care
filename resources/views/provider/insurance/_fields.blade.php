{{-- Insurance form fields. $ins = existing insurance or null; $prefix keeps ids unique. --}}
@php
    $editing = $ins !== null;
    // Was THIS form the one just sent back with mistakes?
    $submitted = $editing ? (string) old('editing') === (string) $ins->id : (session()->hasOldInput() && ! old('editing'));
    $fromModel = function ($field) use ($ins) {
        $v = $ins->{$field} ?? null;
        return $v instanceof \Carbon\CarbonInterface ? $v->format('Y-m-d') : $v;
    };
    $val = fn ($field, $default = null) => $submitted ? old($field, $default) : ($editing ? ($fromModel($field) ?? $default) : $default);
    $showErrors = $submitted;
@endphp
<div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
    <div class="kc-field">
        <label for="{{ $prefix }}priority">Order</label>
        <select id="{{ $prefix }}priority" name="priority" class="kc-input">
            <option value="primary" @selected($val('priority', 'primary') === 'primary')>Primary</option>
            <option value="secondary" @selected($val('priority') === 'secondary')>Secondary</option>
        </select>
    </div>
    <div class="kc-field">
        <label for="{{ $prefix }}plan_type">Type</label>
        <select id="{{ $prefix }}plan_type" name="plan_type" class="kc-input">
            @foreach(\App\Models\PatientInsurance::PLAN_TYPES as $key => $label)
                <option value="{{ $key }}" @selected($val('plan_type', 'medicaid') === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
</div>
<div class="kc-field">
    <label for="{{ $prefix }}payer_name">Insurance company or program</label>
    <input id="{{ $prefix }}payer_name" name="payer_name" class="kc-input" required maxlength="120" value="{{ $val('payer_name') }}" placeholder="e.g. Washington Apple Health">
    @if($showErrors) @error('payer_name')<p class="kc-field-error">{{ $message }}</p>@enderror @endif
</div>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
    <div class="kc-field">
        <label for="{{ $prefix }}member_id">Member ID</label>
        <input id="{{ $prefix }}member_id" name="member_id" class="kc-input" required maxlength="60" value="{{ $val('member_id') }}">
        @if($showErrors) @error('member_id')<p class="kc-field-error">{{ $message }}</p>@enderror @endif
    </div>
    <div class="kc-field">
        <label for="{{ $prefix }}group_number">Group number (optional)</label>
        <input id="{{ $prefix }}group_number" name="group_number" class="kc-input" maxlength="60" value="{{ $val('group_number') }}">
    </div>
</div>
<div class="kc-field">
    <label for="{{ $prefix }}payer_id">Payer ID (optional)</label>
    <input id="{{ $prefix }}payer_id" name="payer_id" class="kc-input" maxlength="40" value="{{ $val('payer_id') }}">
    <p class="kc-hint">The clearinghouse's code for this insurer. Leave empty if you don't know it yet.</p>
</div>
<div class="kc-field">
    <label for="{{ $prefix }}subscriber_relationship">Policy holder</label>
    <select id="{{ $prefix }}subscriber_relationship" name="subscriber_relationship" class="kc-input">
        @foreach(\App\Models\PatientInsurance::RELATIONSHIPS as $key => $label)
            <option value="{{ $key }}" @selected($val('subscriber_relationship', 'self') === $key)>{{ $label }}</option>
        @endforeach
    </select>
</div>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
    <div class="kc-field">
        <label for="{{ $prefix }}subscriber_name">Policy holder's name</label>
        <input id="{{ $prefix }}subscriber_name" name="subscriber_name" class="kc-input" maxlength="120" value="{{ $val('subscriber_name') }}">
        <p class="kc-hint">Only if the patient is not the policy holder.</p>
        @if($showErrors) @error('subscriber_name')<p class="kc-field-error">{{ $message }}</p>@enderror @endif
    </div>
    <div class="kc-field">
        <label for="{{ $prefix }}subscriber_dob">Policy holder's birth date</label>
        <input id="{{ $prefix }}subscriber_dob" name="subscriber_dob" type="date" class="kc-input" value="{{ $val('subscriber_dob') }}">
        @if($showErrors) @error('subscriber_dob')<p class="kc-field-error">{{ $message }}</p>@enderror @endif
    </div>
</div>
<div class="kc-field">
    <label for="{{ $prefix }}subscriber_sex">Policy holder's sex (as on the insurance card)</label>
    <select id="{{ $prefix }}subscriber_sex" name="subscriber_sex" class="kc-input">
        <option value="" @selected(! $val('subscriber_sex'))>Same as patient record</option>
        <option value="F" @selected($val('subscriber_sex') === 'F')>Female</option>
        <option value="M" @selected($val('subscriber_sex') === 'M')>Male</option>
        <option value="U" @selected($val('subscriber_sex') === 'U')>Unknown</option>
    </select>
</div>
<div class="kc-field">
    <label for="{{ $prefix }}subscriber_address">Policy holder's street address</label>
    <input id="{{ $prefix }}subscriber_address" name="subscriber_address" class="kc-input" required maxlength="160" value="{{ $val('subscriber_address') }}">
    <p class="kc-hint">For a resident, this is usually the home's address.</p>
    @if($showErrors) @error('subscriber_address')<p class="kc-field-error">{{ $message }}</p>@enderror @endif
</div>
<div style="display:grid;grid-template-columns:2fr 1fr 1fr;gap:12px">
    <div class="kc-field">
        <label for="{{ $prefix }}subscriber_city">City</label>
        <input id="{{ $prefix }}subscriber_city" name="subscriber_city" class="kc-input" required maxlength="80" value="{{ $val('subscriber_city') }}">
        @if($showErrors) @error('subscriber_city')<p class="kc-field-error">{{ $message }}</p>@enderror @endif
    </div>
    <div class="kc-field">
        <label for="{{ $prefix }}subscriber_state">State</label>
        <input id="{{ $prefix }}subscriber_state" name="subscriber_state" class="kc-input" required maxlength="2" value="{{ $val('subscriber_state', 'WA') }}">
        @if($showErrors) @error('subscriber_state')<p class="kc-field-error">{{ $message }}</p>@enderror @endif
    </div>
    <div class="kc-field">
        <label for="{{ $prefix }}subscriber_zip">ZIP</label>
        <input id="{{ $prefix }}subscriber_zip" name="subscriber_zip" class="kc-input" required maxlength="10" value="{{ $val('subscriber_zip') }}">
        @if($showErrors) @error('subscriber_zip')<p class="kc-field-error">{{ $message }}</p>@enderror @endif
    </div>
</div>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
    <div class="kc-field">
        <label for="{{ $prefix }}effective_date">Starts</label>
        <input id="{{ $prefix }}effective_date" name="effective_date" type="date" class="kc-input" value="{{ $val('effective_date') }}">
    </div>
    <div class="kc-field">
        <label for="{{ $prefix }}end_date">Ends (optional)</label>
        <input id="{{ $prefix }}end_date" name="end_date" type="date" class="kc-input" value="{{ $val('end_date') }}">
        @if($showErrors) @error('end_date')<p class="kc-field-error">{{ $message }}</p>@enderror @endif
    </div>
</div>
