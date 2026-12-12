@extends('layouts.app')

@section('content')
@php $m = fn ($c) => \App\Models\Invoice::money((int) $c); @endphp
<div class="kc-page">
    <div class="kc-page-head">
        <div>
            <h1>Family invoices</h1>
            <p class="kc-hint">Bill each resident's family for private-pay care. Families get an email with a link to pay online.</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
            <form method="POST" action="{{ route('facility.invoices.copy') }}">@csrf<button class="kc-btn kc-btn--ghost" type="submit">Copy last month's invoices</button></form>
            <a class="kc-btn kc-btn--primary" href="{{ route('facility.invoices.create') }}">New invoice</a>
        </div>
    </div>

    @unless($facility->stripe_connect_ready)
        <div class="kc-callout">
            <p><b style="color:#fff">Get paid online.</b> Connect your home's bank through Stripe so families can pay by card or bank account. Money goes straight to your account.</p>
            <a class="kc-btn kc-btn--light kc-btn--sm" href="{{ route('facility.invoices.payments') }}">Set up online payments</a>
        </div>
    @endunless

    <ul class="kc-stats">
        <li><strong class="kc-money">{{ $m($totals['outstanding']) }}</strong>waiting to be paid</li>
        <li><strong class="kc-money" style="{{ $totals['overdue'] ? 'color:#9a2c1b' : '' }}">{{ $m($totals['overdue']) }}</strong>overdue</li>
        <li><strong class="kc-money">{{ $m($totals['paid_month']) }}</strong>paid this month</li>
    </ul>

    <div style="display:flex;gap:8px;margin-bottom:12px;flex-wrap:wrap">
        @foreach(['' => 'All', 'draft' => 'Drafts', 'sent' => 'Sent', 'paid' => 'Paid', 'void' => 'Void'] as $k => $label)
            <a class="kc-btn kc-btn--sm {{ ($status ?? '') === $k ? 'kc-btn--primary' : 'kc-btn--ghost' }}" href="{{ route('facility.invoices.index', array_filter(['status' => $k])) }}">{{ $label }}</a>
        @endforeach
    </div>

    <div class="kc-card">
        <div class="kc-table-wrap">
            <table class="kc-table">
                <thead><tr><th>Invoice</th><th>Resident</th><th>Bill to</th><th>Due</th><th style="text-align:right">Balance</th><th>Status</th></tr></thead>
                <tbody>
                @forelse($invoices as $i)
                    <tr>
                        <td><a href="{{ route('facility.invoices.show', $i) }}" style="color:var(--kc-teal-deep)"><b>{{ $i->number }}</b></a><div class="kc-list-sub">{{ $i->issue_date?->format('M j, Y') }}</div></td>
                        <td>{{ $i->client?->name }}</td>
                        <td>{{ $i->bill_to_name }}</td>
                        <td>{{ $i->due_date?->format('M j') }}</td>
                        <td style="text-align:right" class="kc-money">{{ $m($i->status === 'paid' ? $i->total_cents : $i->balanceCents()) }}</td>
                        <td><span class="kc-pill kc-pill--{{ ['paid' => 'completed', 'sent' => $i->isOverdue() ? 'missed' : 'scheduled', 'void' => 'cancelled'][$i->status] ?? 'none' }}">{{ $i->displayStatus() }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="kc-empty">No invoices yet. <a href="{{ route('facility.invoices.create') }}">Make your first invoice</a></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div style="margin-top:12px">{{ $invoices->links() }}</div>
</div>
@endsection
