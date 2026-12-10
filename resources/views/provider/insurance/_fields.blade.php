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
