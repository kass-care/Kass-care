@extends('layouts.app')

@section('content')
@php
    $d = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->format('Y-m-d') : '';
    $labels = ['needs' => 'What they need help with', 'can_do' => 'What they can do themselves', 'preferences' => 'Their preferences', 'support' => 'How staff will help', 'who' => 'Who', 'how_often' => 'How often / when'];
@endphp
<div class="kc-page">
    <div class="kc-page-head">
        <div>
            <h1>{{ $plan->exists ? 'Edit care plan draft' : ($revisionOf ? 'Revise care plan' : 'New care plan') }}: {{ $resident->name }}</h1>
            <p class="kc-hint">Write in plain words, the way you would explain it to a new caregiver. Fill in the areas that apply; skip the rest. You can save and come back.</p>
        </div>
        <a class="kc-btn kc-btn--ghost" href="{{ route('facility.care-plans.index') }}">Back to care plans</a>
    </div>

    @if($revisionOf)
        <div class="kc-callout" style="margin-bottom:16px">This starts from version {{ $revisionOf->version }}. The current plan stays active until you sign this one.</div>
    @endif

    <form method="POST" action="{{ $plan->exists ? route('facility.care-plans.update', $plan) : route('facility.care-plans.store', $resident->id) }}">
        @csrf
        @if($plan->exists) @method('PUT') @endif

        <div class="kc-card">
            <div class="kc-card-head"><h2>About this plan</h2></div>
            <div class="kc-form">
                <div class="kc-form-grid" style="grid-template-columns:repeat(auto-fit,minmax(220px,1fr))">
                    <div class="kc-field">
                        <label for="plan_type">Type</label>
                        <select id="plan_type" name="plan_type" class="kc-input">
                            <option value="preliminary" @selected(old('plan_type', $plan->plan_type) === 'preliminary')>Preliminary (at move-in)</option>
                            <option value="full" @selected(old('plan_type', $plan->plan_type) === 'full')>Full negotiated care plan</option>
                        </select>
                    </div>
                    <div class="kc-field">
                        <label for="move_in_date">Move-in date</label>
                        <input id="move_in_date" type="date" name="move_in_date" class="kc-input" value="{{ old('move_in_date', $d($plan->move_in_date)) }}">
                    </div>
                    <div class="kc-field">
                        <label for="review_reason">Reason for this plan</label>
                        <select id="review_reason" name="review_reason" class="kc-input">
                            @foreach(['Move-in', 'Assessment completed', 'Annual review', 'Significant change', 'Resident request', 'Other'] as $r)
                                <option @selected(old('review_reason', $plan->review_reason ?? ($revisionOf ? 'Annual review' : 'Move-in')) === $r)>{{ $r }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="kc-field">
                    <label for="participants">Who took part in planning</label>
                    <input id="participants" name="participants" class="kc-input" maxlength="500" placeholder="Resident, daughter (Ruth), case manager, nurse delegator…" value="{{ old('participants', $plan->participants) }}">
                </div>
                <div class="kc-form-grid" style="grid-template-columns:1fr 1fr">
                    <div class="kc-field"><label for="resident_strengths">Strengths</label><textarea id="resident_strengths" name="resident_strengths" rows="3" class="kc-input">{{ old('resident_strengths', $plan->resident_strengths) }}</textarea></div>
                    <div class="kc-field"><label for="resident_goals">Goals in their own words</label><textarea id="resident_goals" name="resident_goals" rows="3" class="kc-input">{{ old('resident_goals', $plan->resident_goals) }}</textarea></div>
                </div>
                <div class="kc-field">
                    <label for="medication_support">Medication support</label>
                    <select id="medication_support" name="medication_support" class="kc-input">
                        <option value="">Choose…</option>
                        @foreach(config('care_plan.medication_support') as $k => $l)
                            <option value="{{ $k }}" @selected(old('medication_support', $plan->medication_support) === $k)>{{ $l }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        @foreach(config('care_plan.sections') as $key => [$title, $help])
            @php $s = $plan->exists || $plan->sections ? $plan->section($key) : []; $open = old("sections.$key") || array_filter($s ?? []); @endphp
            <details class="kc-card" style="margin-top:14px" @if($open) open @endif>
                <summary class="kc-card-head" style="cursor:pointer;list-style:none"><h2 style="display:inline">{{ $title }}</h2> <span class="kc-hint">· {{ $help }}</span></summary>
                <div class="kc-form">
                    <div class="kc-form-grid" style="grid-template-columns:1fr 1fr">
                        @foreach($labels as $field => $label)
                            <div class="kc-field" @if(in_array($field, ['who', 'how_often'])) @endif>
                                <label for="s_{{ $key }}_{{ $field }}">{{ $label }}</label>
                                @if(in_array($field, ['who', 'how_often']))
                                    <input id="s_{{ $key }}_{{ $field }}" name="sections[{{ $key }}][{{ $field }}]" class="kc-input" maxlength="500" value="{{ old("sections.$key.$field", $s[$field] ?? '') }}">
                                @else
                                    <textarea id="s_{{ $key }}_{{ $field }}" name="sections[{{ $key }}][{{ $field }}]" rows="2" class="kc-input">{{ old("sections.$key.$field", $s[$field] ?? '') }}</textarea>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </details>
        @endforeach

        <div class="kc-card" style="margin-top:14px">
            <div class="kc-card-head"><h2>Safety and wishes</h2></div>
            <div class="kc-form">
                <div class="kc-field"><label for="emergency_evacuation">Emergency evacuation: help needed to leave the home</label><textarea id="emergency_evacuation" name="emergency_evacuation" rows="2" class="kc-input">{{ old('emergency_evacuation', $plan->emergency_evacuation) }}</textarea></div>
                <div class="kc-field"><label for="advance_directives">Advance directives, POLST, code status, health care decision maker</label><textarea id="advance_directives" name="advance_directives" rows="2" class="kc-input">{{ old('advance_directives', $plan->advance_directives) }}</textarea></div>
                <div class="kc-field"><label for="other_notes">Anything else staff must know</label><textarea id="other_notes" name="other_notes" rows="3" class="kc-input">{{ old('other_notes', $plan->other_notes) }}</textarea></div>
                <button class="kc-btn kc-btn--primary" type="submit">Save draft</button>
            </div>
        </div>
    </form>
</div>
@endsection
