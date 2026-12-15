@extends('layouts.app')

@section('content')
<div class="kc-page">
    <div class="kc-page-head">
        <div>
            <h1>Admissions</h1>
            <p class="kc-hint">Admit a new resident step by step, and see what is still missing for each resident. Everything here builds the Kardex caregivers see.</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap"><a class="kc-btn kc-btn--ghost" href="{{ route('facility.kardex.print-all') }}">Print all Kardex</a><a class="kc-btn kc-btn--primary" href="{{ route('facility.admissions.create') }}">Admit a new resident</a></div>
    </div>

    <div class="kc-card">
        @forelse($rows as $r)
            <div style="display:flex;gap:16px;align-items:center;padding:14px 20px;border-top:1px solid var(--kc-line);flex-wrap:wrap">
                <div style="flex:1;min-width:220px">
                    <b>{{ $r->client->name }}</b>
                    @if($r->profile->code_status && $r->profile->code_status !== 'full_code')<span class="kc-pill kc-pill--missed" style="margin-left:6px">{{ $r->profile->label('code_status') }}</span>@endif
                    <div class="kc-list-sub">
                        {{ $r->percent }}% complete
                        @if($r->missing) · Missing: {{ implode(', ', $r->missing) }}{{ $r->percent < 100 && count($r->missing) === 3 ? '…' : '' }}@endif
                    </div>
                    <div class="kc-bar" style="margin-top:6px;max-width:300px"><span style="width:{{ $r->percent }}%"></span></div>
                </div>
                <a class="kc-btn kc-btn--ghost kc-btn--sm" href="{{ route('facility.kardex.show', $r->client->id) }}">Kardex</a>
                <a class="kc-btn kc-btn--{{ $r->percent < 100 ? 'primary' : 'ghost' }} kc-btn--sm" href="{{ route('facility.admissions.step', [$r->client->id, 6]) }}">{{ $r->percent < 100 ? 'Finish admission' : 'Review' }}</a>
            </div>
        @empty
            <div class="kc-empty">No residents yet. <a href="{{ route('facility.admissions.create') }}">Admit your first resident</a></div>
        @endforelse
    </div>
</div>
@endsection
