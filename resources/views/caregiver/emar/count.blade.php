@extends('layouts.app')

@section('content')
<div class="kc-page">
    <div class="kc-page-head">
        <div>
            <h1>{{ __('Controlled medicine count') }}</h1>
            <p class="kc-hint">{{ __('Count each controlled medicine with a second staff member. Enter the number you see, not the number on the screen.') }}</p>
        </div>
        <a class="kc-btn kc-btn--ghost" href="{{ route('caregiver.emar.index') }}">{{ __('Back') }}</a>
    </div>

    @if($errors->any())<div class="kc-flash kc-flash--err" role="alert" style="margin-bottom:14px">{{ $errors->first() }}</div>@endif

    @if($meds->isEmpty())
        <div class="kc-card"><div class="kc-empty">{{ __('No controlled medicines in your home.') }}</div></div>
    @else
        <form method="POST" action="{{ route('caregiver.emar.count.store') }}" class="kc-card">
            @csrf
            <div style="padding:16px 20px">
                <div class="kc-field" style="margin:0">
                    <label for="witness_name">{{ __('Second person counting with you (witness)') }}</label>
                    <input id="witness_name" name="witness_name" class="kc-input" required maxlength="120" value="{{ old('witness_name') }}">
                </div>
            </div>
            @foreach($meds as $m)
                <div class="kc-task">
                    <div class="kc-task-title">{{ $m->medication_name }} {{ $m->dose }}</div>
                    <p class="kc-task-help">{{ $m->client_name }}</p>
                    <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
                        <label for="c-{{ $m->id }}" style="font-weight:700">{{ __('Number counted') }}</label>
                        <input id="c-{{ $m->id }}" type="number" min="0" inputmode="numeric" name="counted[{{ $m->id }}]" value="{{ old("counted.{$m->id}") }}" class="kc-input" style="width:120px">
                        <input type="text" name="note[{{ $m->id }}]" maxlength="500" class="kc-input" style="flex:1;min-width:180px" placeholder="{{ __('Note (if the count is different)') }}" aria-label="{{ __('Note') }}">
                    </div>
                </div>
            @endforeach
            <div style="padding:16px 20px;border-top:1px solid var(--kc-line)">
                <button class="kc-btn kc-btn--primary" type="submit">{{ __('Save count') }}</button>
            </div>
        </form>
    @endif
</div>
@endsection
