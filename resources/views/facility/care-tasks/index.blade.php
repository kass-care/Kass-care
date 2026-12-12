@extends('layouts.app')

@section('content')
@php $time = fn ($v) => $v ? $v->copy()->timezone(config('app.local_timezone'))->format('g:i A') : ''; @endphp
<div class="kc-page">
    <div class="kc-page-head">
        <div>
            <h1>Care given · {{ $day->format('l, F j') }}</h1>
            <p class="kc-hint">Each resident's care plan tasks and what your caregivers recorded. Tasks come from "How staff will help" in each care plan.</p>
        </div>
        <form method="GET" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
            <a class="kc-btn kc-btn--ghost kc-btn--sm" href="?date={{ $day->copy()->subDay()->toDateString() }}">← Previous day</a>
            <input type="date" name="date" class="kc-input" style="width:auto" value="{{ $day->toDateString() }}" onchange="this.form.submit()" aria-label="Choose a day">
            <a class="kc-btn kc-btn--ghost kc-btn--sm" href="?date={{ $day->copy()->addDay()->toDateString() }}">Next day →</a>
        </form>
    </div>

    <ul class="kc-stats">
        <li><strong>{{ $totals['done'] }}</strong>tasks done</li>
        <li><strong>{{ $totals['open'] }}</strong>not recorded yet</li>
        <li><strong style="{{ $totals['refused'] ? 'color:#9a2c1b' : '' }}">{{ $totals['refused'] }}</strong>refused</li>
        @if($totals['no_plan'])<li><strong>{{ $totals['no_plan'] }}</strong>{{ \Illuminate\Support\Str::plural('resident', $totals['no_plan']) }} without care plan tasks</li>@endif
    </ul>

    @forelse($rows as $r)
        <details class="kc-card" style="margin-bottom:12px" @if($r->summary['refused']) open @endif>
            <summary class="kc-card-head" style="cursor:pointer;list-style:none">
                <div style="flex:1">
                    <h2 style="margin:0">{{ $r->client->name }}</h2>
                    @if($r->tasks->isEmpty())
                        <span class="kc-hint">No tasks yet · <a href="{{ route('facility.care-plans.index') }}">Finish the care plan</a></span>
                    @else
                        <span class="kc-hint">{{ $r->summary['done'] }} of {{ $r->summary['total'] }} done @if($r->summary['refused']) · <b style="color:#9a2c1b">{{ $r->summary['refused'] }} refused</b>@endif @if($r->summary['open']) · {{ $r->summary['open'] }} not recorded @endif</span>
                    @endif
                </div>
                @if($r->tasks->isNotEmpty())<div class="kc-bar" style="width:140px"><span style="width:{{ $r->summary['percent'] }}%"></span></div>@endif
            </summary>
            @if($r->tasks->isNotEmpty())
                <div class="kc-table-wrap">
                    <table class="kc-table">
                        <thead><tr><th>Task</th><th>Latest</th><th>By</th><th>Note</th></tr></thead>
                        <tbody>
                        @foreach($r->tasks as $t)
                            @php $last = $r->latest->get($t->key); @endphp
                            <tr>
                                <td><b>{{ $t->title }}</b><div class="kc-list-sub">{{ \Illuminate\Support\Str::limit($t->support, 90) }}</div></td>
                                <td>
                                    @if($last)
                                        <span class="kc-pill kc-pill--{{ $last->status === 'done' ? 'completed' : ($last->status === 'refused' ? 'missed' : 'none') }}">{{ \App\Models\CareTaskCheck::STATUSES[$last->status] }}</span>
                                        <div class="kc-list-sub">{{ $time($last->checked_at) }}</div>
                                    @else
                                        <span class="kc-pill kc-pill--none">Not recorded</span>
                                    @endif
                                </td>
                                <td>{{ $last?->user?->name }}</td>
                                <td>{{ $last?->note }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                @if($r->history->count() > $r->latest->count())
                    <div style="padding:12px 20px" class="kc-list-sub">
                        Earlier today:
                        @foreach($r->history->slice(0, 12) as $h)
                            {{ $h->task_label }} {{ strtolower(\App\Models\CareTaskCheck::STATUSES[$h->status]) }} {{ $time($h->checked_at) }}{{ $h->user ? ' (' . $h->user->name . ')' : '' }}@if(! $loop->last) · @endif
                        @endforeach
                    </div>
                @endif
            @endif
        </details>
    @empty
        <div class="kc-card"><div class="kc-empty">No residents yet.</div></div>
    @endforelse
</div>
@endsection
