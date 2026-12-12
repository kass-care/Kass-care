@extends('layouts.app')

@section('content')
<div class="kc-page">
    <div class="kc-page-head">
        <div><h1>{{ __('Care plan') }}</h1><p class="kc-hint">{{ __('How to support') }} {{ $resident->name }}{{ __('. Follow this plan and tell your manager if something has changed.') }}</p></div>
        <a class="kc-btn kc-btn--ghost" href="{{ route('caregiver.dashboard') }}">{{ __('Back') }}</a>
    </div>
    @if($plan)
        <div class="kc-card">@include('facility.care-plans._document')</div>
    @else
        <div class="kc-card"><div class="kc-empty">{{ $resident->name }} {{ __('does not have an active care plan yet. Ask your manager.') }}</div></div>
    @endif
</div>
@endsection
