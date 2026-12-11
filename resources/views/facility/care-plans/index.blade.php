@extends('layouts.app')

@section('content')
<div class="kc-page">
    <div class="kc-page-head">
        <div>
            <h1>Care plans</h1>
            <p class="kc-hint">Each resident's Negotiated Care Plan: what they need, what they prefer, and how your team helps. Review at least every {{ config('care_plan.review_months') }} months and after any significant change.</p>
        </div>
    </div>

    <div class="kc-tiles">
        <div class="kc-tile {{ $counts['missing'] ? 'kc-tile--bad' : '' }}"><b>{{ $counts['missing'] }}</b><span>Residents without an active plan</span></div>
        <div class="kc-tile {{ $counts['overdue'] ? 'kc-tile--bad' : '' }}"><b>{{ $counts['overdue'] }}</b><span>Reviews overdue</span></div>
        <div class="kc-tile {{ $counts['due_soon'] ? 'kc-tile--warn' : '' }}"><b>{{ $counts['due_soon'] }}</b><span>Reviews due in {{ config('care_plan.review_warning_days') }} days</span></div>
    </div>

    <div class="kc-card">
        <div class="kc-card-head"><h2>Residents</h2></div>
        @if($rows->isEmpty())
            <div class="kc-empty">Add residents first, then create their care plans here.</div>
        @else
        <div style="overflow-x:auto">
        <table class="kc-table">
            <thead><tr><th>Resident</th><th>Active plan</th><th>Next review</th><th>Draft</th><th></th></tr></thead>
            <tbody>
            @foreach($rows as $row)
                @php $a = $row->active; $state = $a?->reviewState(); @endphp
                <tr>
                    <td><b>{{ $row->resident->name }}</b>@if($row->resident->room)<div class="kc-list-sub">Room {{ $row->resident->room }}</div>@endif</td>
                    <td>
                        @if($a)
                            <a href="{{ route('facility.care-plans.show', $a) }}">Version {{ $a->version }}</a>
                            <div class="kc-list-sub">since {{ $a->effective_date?->format('M j, Y') }}</div>
                        @else
                            <span class="kc-pill kc-pill--missed">None</span>
                        @endif
                    </td>
                    <td>
                        @if($a?->next_review_date)
                            <span class="kc-pill {{ $state === 'overdue' ? 'kc-pill--missed' : ($state === 'due_soon' ? 'kc-pill--in_progress' : 'kc-pill--completed') }}">{{ $a->next_review_date->format('M j, Y') }}</span>
                        @else — @endif
                    </td>
                    <td>@if($row->draft)<a href="{{ route('facility.care-plans.show', $row->draft) }}">Draft v{{ $row->draft->version }}</a>@else — @endif</td>
                    <td style="text-align:right">
                        @if($row->draft)
                            <a class="kc-btn kc-btn--ghost kc-btn--sm" href="{{ route('facility.care-plans.edit', $row->draft) }}">Continue draft</a>
                        @elseif($a)
                            <a class="kc-btn kc-btn--ghost kc-btn--sm" href="{{ route('facility.care-plans.create', $row->resident->id) }}">Review / revise</a>
                        @else
                            <a class="kc-btn kc-btn--primary kc-btn--sm" href="{{ route('facility.care-plans.create', $row->resident->id) }}">Create plan</a>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
        </div>
        @endif
    </div>
</div>
@endsection
