@extends('layouts.app')

@section('title', 'Billing')

@section('content')
@php $money = fn ($v) => '$' . number_format((float) $v, 2); @endphp
<div class="kc-page">
    <div class="kc-page-head">
        <div>
            <h1>Billing</h1>
            <p>What you've been paid, what's waiting, and the visits you haven't billed yet.</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
            <a class="kc-btn kc-btn--ghost" href="{{ route('provider.billing.profile') }}">Billing profile</a>
            <a class="kc-btn kc-btn--primary" href="{{ route('provider.claims.index') }}">All claims</a>
        </div>
    </div>

    @if(! empty($profileProblems))
        <div class="kc-callout" role="alert" style="margin-bottom:20px">
            <strong>Finish your billing profile before you send claims:</strong>
            <ul style="margin:8px 0 0;padding-left:20px">
                @foreach($profileProblems as $p)<li>{{ $p }}</li>@endforeach
            </ul>
            <a class="kc-btn kc-btn--primary kc-btn--sm" style="margin-top:10px" href="{{ route('provider.billing.profile') }}">Open billing profile</a>
        </div>
    @endif

    <div class="kc-tiles" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr))">
        <div class="kc-tile"><b>{{ $money($paidThisMonth) }}</b><span>Paid this month ({{ $paidThisMonthCount }})</span></div>
        <a class="kc-tile" href="{{ route('provider.claims.index') }}"><b>{{ $waitingCount }}</b><span>Waiting on payers · {{ $money($waitingAmount) }}</span></a>
        <a class="kc-tile {{ $denied->count() ? 'kc-tile--bad' : '' }}" href="#denials"><b>{{ $denied->count() }}</b><span>Denied, to fix</span></a>
        <a class="kc-tile {{ $unbilled->count() ? 'kc-tile--warn' : '' }}" href="#unbilled"><b>{{ $unbilled->count() }}</b><span>Visits not billed</span></a>
        <div class="kc-tile"><b>{{ $avgDaysToPay !== null ? $avgDaysToPay . ' days' : '—' }}</b><span>Average time to get paid</span></div>
    </div>

    <div class="kc-grid kc-grid--2-1">
        <section class="kc-card" id="unbilled" aria-labelledby="unbilled-title">
            <div class="kc-card-head">
                <h2 id="unbilled-title">Money left on the table</h2>
                @if($unbilledValue > 0)<span class="kc-list-sub">about {{ $money($unbilledValue) }}</span>@endif
            </div>
            @if($unbilled->isEmpty())
                <div class="kc-empty"><strong>Nothing left to bill</strong>Every signed note from the last 120 days has a claim.</div>
            @else
                <p class="kc-hint" style="padding:0 20px">Signed notes from the last 120 days with no claim yet. Insurers have filing deadlines, so bill the oldest first.</p>
                <div class="kc-table-wrap">
                    <table class="kc-table">
                        <thead><tr><th>Patient</th><th>Note signed</th><th></th></tr></thead>
                        <tbody>
                        @foreach($unbilled->sortBy('created_at') as $note)
                            <tr>
                                <td><strong>{{ $note->visit->client->name ?? 'Patient' }}</strong></td>
                                <td>{{ optional($note->signed_at ?? $note->created_at)->format('M j, Y') }}
                                    <p class="kc-list-sub">{{ optional($note->signed_at ?? $note->created_at)->diffForHumans() }}</p></td>
                                <td style="text-align:right">
                                    @if($canBill)
                                        <a class="kc-btn kc-btn--primary kc-btn--sm" href="{{ route('provider.coding.assistant', $note->id) }}">Bill it</a>
                                    @else
                                        <span class="kc-list-sub">Billing is in Provider Pro</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="kc-card" id="denials" aria-labelledby="denials-title">
            <div class="kc-card-head"><h2 id="denials-title">Denials to fix</h2></div>
            @if($denied->isEmpty())
                <div class="kc-empty"><strong>No denials</strong>Nice work.</div>
            @else
                <ul class="kc-list" style="list-style:none;margin:0;padding:0">
                    @foreach($denied as $claim)
                        <li style="padding:12px 20px;border-top:1px solid var(--kc-line)">
                            <a href="{{ route('provider.claims.show', $claim->id) }}" style="font-weight:700;color:var(--kc-ink)">{{ $claim->client->name ?? 'Patient' }} · {{ $claim->claim_number }}</a>
                            <p class="kc-list-sub">{{ $claim->denial_reason ?: 'No reason recorded' }}</p>
                        </li>
                    @endforeach
                </ul>
            @endif
            @if($draftCount)
                <p class="kc-hint" style="padding:12px 20px">{{ $draftCount }} draft {{ \Illuminate\Support\Str::plural('claim', $draftCount) }} not sent yet. <a href="{{ route('provider.claims.index') }}">Open claims</a></p>
            @endif
        </section>
    </div>
</div>
@endsection
