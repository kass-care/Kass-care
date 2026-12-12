@extends('layouts.app')

@section('content')
<div class="kc-page">
    <div class="kc-page-head">
        <div>
            <h1>{{ __('Care checklist') }}</h1>
            <p class="kc-hint">{{ __('Today,') }} {{ \Illuminate\Support\Carbon::parse($today)->format('l, F j') }}{{ __('. Tick each task from the resident\'s care plan as you do it.') }}</p>
        </div>
        <a class="kc-btn kc-btn--ghost" href="{{ route('caregiver.dashboard') }}">{{ __('Back') }}</a>
    </div>

    <div class="kc-card">
        @forelse($rows as $r)
            <a href="{{ route('caregiver.care-tasks.show', array_filter(['client' => $r->client->id, 'visit_id' => $r->visit_id])) }}" class="kc-task" style="display:flex;gap:16px;align-items:center;text-decoration:none;color:inherit">
                <div style="flex:1;min-width:0">
                    <div class="kc-task-title">{{ $r->client->name }} @if($r->visit_id)<span class="kc-pill kc-pill--scheduled" style="margin-left:6px">{{ __('Your visit today') }}</span>@endif</div>
                    @if($r->summary['total'])
                        <div class="kc-list-sub">{{ $r->summary['done'] }} {{ __('of') }} {{ $r->summary['total'] }} {{ __('done') }} @if($r->summary['refused']) · <span style="color:#9a2c1b">{{ $r->summary['refused'] }} {{ __('refused') }}</span>@endif @if($r->summary['open']) · {{ $r->summary['open'] }} {{ __('still to do') }} @endif</div>
                        <div class="kc-bar" style="margin-top:8px;max-width:320px"><span style="width:{{ $r->summary['percent'] }}%"></span></div>
                    @else
                        <div class="kc-list-sub">{{ __('No care plan tasks yet. Ask your manager to finish the care plan.') }}</div>
                    @endif
                </div>
                <span class="kc-btn kc-btn--light kc-btn--sm">{{ __('Open') }}</span>
            </a>
        @empty
            <div class="kc-empty">{{ __('No residents in your home yet.') }}</div>
        @endforelse
    </div>
</div>
@endsection
