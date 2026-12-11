@extends('layouts.app')

@section('content')
<div class="kc-page">
    <div class="kc-page-head">
        <div><h1>Care plan</h1><p class="kc-hint">How to support {{ $resident->name }}. Follow this plan and tell your manager if something has changed.</p></div>
        <a class="kc-btn kc-btn--ghost" href="{{ route('caregiver.dashboard') }}">Back</a>
    </div>
    @if($plan)
        <div class="kc-card">@include('facility.care-plans._document')</div>
    @else
        <div class="kc-card"><div class="kc-empty">{{ $resident->name }} does not have an active care plan yet. Ask your manager.</div></div>
    @endif
</div>
@endsection
