@extends('layouts.app')

@section('content')
@php $time = fn ($v) => $v ? $v->copy()->timezone(config('app.local_timezone'))->format('g:i A') : ''; @endphp
<div class="kc-page">
    <div class="kc-page-head">
        <div>
            <h1>{{ $client->name }}</h1>
            <p class="kc-hint">{{ __('Care checklist for today. Choose one answer for each task you did, then press Save.') }}</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
            <a class="kc-btn kc-btn--ghost" href="{{ route('caregiver.kardex.show', $client->id) }}">{{ __('Kardex') }}</a>
            <a class="kc-btn kc-btn--ghost" href="{{ route('caregiver.care-plans.show', $client->id) }}">{{ __('Full care plan') }}</a>
            <a class="kc-btn kc-btn--ghost" href="{{ route('caregiver.care-tasks.index') }}">{{ __('All residents') }}</a>
        </div>
    </div>

    @if($errors->any())
        <div class="kc-flash kc-flash--err" role="alert" style="margin-bottom:14px">{{ $errors->first() }}</div>
    @endif

    @if($tasks->isEmpty())
        <div class="kc-card"><div class="kc-empty">{{ $client->name }} {{ __('has no care plan tasks yet. A task appears here for every part of the care plan where "How staff will help" is filled in. Ask your manager.') }}</div></div>
    @else
        <ul class="kc-stats">
            <li><strong>{{ $summary['done'] }}</strong>{{ __('done') }}</li>
            <li><strong>{{ $summary['open'] }}</strong>{{ __('still to do') }}</li>
            @if($summary['refused'])<li><strong style="color:#9a2c1b">{{ $summary['refused'] }}</strong>{{ __('refused') }}</li>@endif
        </ul>

        <form method="POST" action="{{ route('caregiver.care-tasks.store', $client->id) }}" class="kc-card">
            @csrf
            @if($visitId)<input type="hidden" name="visit_id" value="{{ $visitId }}">@endif
            @foreach($tasks as $t)
                @php $last = $latest->get($t->key); @endphp
                <div class="kc-task">
                    <div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap">
                        <div class="kc-task-title">{{ __($t->title) }}</div>
                        @if($last)
                            <span class="kc-pill kc-pill--{{ $last->status === 'done' ? 'completed' : ($last->status === 'refused' ? 'missed' : 'none') }}">
                                {{ __(\App\Models\CareTaskCheck::STATUSES[$last->status]) }} · {{ $time($last->checked_at) }}{{ $last->user ? ' · ' . $last->user->name : '' }}
                            </span>
                        @endif
                    </div>
                    <p class="kc-task-help">{{ $t->support }}@if($t->how_often) <span class="kc-hint">({{ $t->how_often }})</span>@endif</p>
                    <div class="kc-choice" role="radiogroup" aria-label="{{ __($t->title) }}">
                        @foreach(\App\Models\CareTaskCheck::STATUSES as $value => $label)
                            <input type="radio" id="s-{{ $t->key }}-{{ $value }}" name="status[{{ $t->key }}]" value="{{ $value }}" @checked(old("status.{$t->key}") === $value)>
                            <label for="s-{{ $t->key }}-{{ $value }}">{{ __($label) }}</label>
                        @endforeach
                    </div>
                    <input type="text" class="kc-input" name="note[{{ $t->key }}]" value="{{ old("note.{$t->key}") }}" maxlength="500"
                           placeholder="{{ __('Note (needed if refused)') }}" aria-label="Note for {{ $t->title }}" style="margin-top:10px;width:100%">
                    @error("note.{$t->key}")<div class="kc-field-error">{{ $message }}</div>@enderror
                </div>
            @endforeach
            <div style="padding:16px 20px;border-top:1px solid var(--kc-line);display:flex;gap:10px;flex-wrap:wrap">
                <button type="submit" class="kc-btn kc-btn--primary">{{ __('Save checklist') }}</button>
                @if($visitId)<a class="kc-btn kc-btn--ghost" href="{{ route('caregiver.checkout', $visitId) }}">{{ __('Go to check out') }}</a>@endif
            </div>
        </form>
    @endif
</div>
@endsection
