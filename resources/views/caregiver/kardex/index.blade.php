@extends('layouts.app')

@section('content')
<div class="kc-page">
    <div class="kc-page-head">
        <div>
            <h1>{{ __('Kardex') }}</h1>
            <p class="kc-hint">{{ __('Know each resident before you help them: code status, allergies, diet, how they move and their medicines.') }}</p>
        </div>
        <a class="kc-btn kc-btn--ghost" href="{{ route('caregiver.dashboard') }}">{{ __('Back') }}</a>
    </div>
    <div class="kc-card">
        @forelse($rows as $k)
            <a href="{{ route('caregiver.kardex.show', $k->client->id) }}" class="kc-task" style="display:flex;gap:14px;align-items:center;text-decoration:none;color:inherit">
                <div style="flex:1;min-width:0">
                    <div class="kc-task-title">{{ $k->client->name }}@if($k->client->room) <span class="kc-list-sub">· {{ __('Room') }} {{ $k->client->room }}</span>@endif</div>
                    <div class="kc-list-sub">
                        <span style="font-weight:800;color:{{ $k->code_danger ? '#b42318' : '#0f766e' }}">{{ __($k->code_label) }}</span>
                        @if($k->allergies) · <span style="color:#b42318;font-weight:700">{{ __('ALLERGIES') }}: {{ \Illuminate\Support\Str::limit($k->allergies, 40) }}</span>@endif
                        @if($k->profile->fall_risk === 'high') · ⚠ {{ __('High fall risk') }}@endif
                    </div>
                </div>
                <span class="kc-btn kc-btn--light kc-btn--sm">{{ __('Open') }}</span>
            </a>
        @empty
            <div class="kc-empty">{{ __('No residents in your home yet.') }}</div>
        @endforelse
    </div>
</div>
@endsection
