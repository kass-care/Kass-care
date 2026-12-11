@extends('layouts.app')

@section('content')
<div class="kc-page">
    <div class="kc-page-head no-print">
        <div>
            <h1>Care plan: {{ $resident->name }}</h1>
            <p class="kc-hint">@if($plan->status === 'draft') Draft. Review it with the resident or their representative, then sign below to make it active. @elseif($plan->status === 'active') This is the plan caregivers follow. @else An older version, kept for your records. @endif</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
            <button class="kc-btn kc-btn--ghost" onclick="window.print()">Print</button>
            @if($plan->status === 'draft')
                <a class="kc-btn kc-btn--ghost" href="{{ route('facility.care-plans.edit', $plan) }}">Edit draft</a>
            @elseif($plan->status === 'active')
                <a class="kc-btn kc-btn--primary" href="{{ route('facility.care-plans.create', $resident->id) }}">Review / revise</a>
            @endif
            <a class="kc-btn kc-btn--ghost" href="{{ route('facility.care-plans.index') }}">All care plans</a>
        </div>
    </div>

    <div class="kc-grid kc-grid--2-1">
        <div class="kc-card">@include('facility.care-plans._document')</div>
        <div class="no-print">
            @if($plan->status === 'draft')
                <form method="POST" action="{{ route('facility.care-plans.sign', $plan) }}" class="kc-card">
                    @csrf
                    <div class="kc-card-head"><h2>Sign and make active</h2></div>
                    <div class="kc-form">
                        <div class="kc-field"><label for="provider_signed_name">For the home (owner or resident manager)</label>
                            <input id="provider_signed_name" name="provider_signed_name" class="kc-input" required value="{{ old('provider_signed_name', auth()->user()->name) }}">
                            @error('provider_signed_name')<p class="kc-field-error">{{ $message }}</p>@enderror</div>
                        <div class="kc-field"><label for="resident_signed_name">Resident or representative</label>
                            <input id="resident_signed_name" name="resident_signed_name" class="kc-input" required value="{{ old('resident_signed_name', $resident->name) }}">
                            @error('resident_signed_name')<p class="kc-field-error">{{ $message }}</p>@enderror</div>
                        <div class="kc-field"><label for="resident_signed_relationship">Their relationship</label>
                            <input id="resident_signed_relationship" name="resident_signed_relationship" class="kc-input" required value="{{ old('resident_signed_relationship', 'Self') }}" placeholder="Self, Daughter, Guardian, POA…">
                            @error('resident_signed_relationship')<p class="kc-field-error">{{ $message }}</p>@enderror</div>
                        <div class="kc-form-grid" style="grid-template-columns:1fr 1fr">
                            <div class="kc-field"><label for="effective_date">Effective</label>
                                <input id="effective_date" type="date" name="effective_date" class="kc-input" required value="{{ old('effective_date', now(config('app.local_timezone'))->toDateString()) }}"></div>
                            <div class="kc-field"><label for="next_review_date">Review by</label>
                                <input id="next_review_date" type="date" name="next_review_date" class="kc-input" required value="{{ old('next_review_date', now(config('app.local_timezone'))->addMonths(config('care_plan.review_months'))->toDateString()) }}">
                                @error('next_review_date')<p class="kc-field-error">{{ $message }}</p>@enderror</div>
                        </div>
                        <label style="display:flex;gap:10px;align-items:flex-start;margin:8px 0 14px">
                            <input type="checkbox" name="confirm" value="1" required>
                            <span>The resident or their representative took part in this plan, reviewed it, and agrees to it.</span>
                        </label>
                        @error('confirm')<p class="kc-field-error">{{ $message }}</p>@enderror
                        <button class="kc-btn kc-btn--primary kc-btn--block" type="submit">Sign and make active</button>
                    </div>
                </form>
            @endif

            <div class="kc-card" style="margin-top:14px">
                <div class="kc-card-head"><h2>Versions</h2></div>
                <ul style="list-style:none;margin:0;padding:8px 20px 16px">
                    @foreach($history as $h)
                        <li style="padding:6px 0"><a href="{{ route('facility.care-plans.show', $h->id) }}" @if($h->id === $plan->id) aria-current="page" style="font-weight:700" @endif>Version {{ $h->version }}</a>
                            <span class="kc-list-sub">· {{ ucfirst($h->status) }} @if($h->effective_date) · {{ \Illuminate\Support\Carbon::parse($h->effective_date)->format('M j, Y') }} @endif</span></li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
