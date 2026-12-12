{{-- Invoice body. Tables only, so it also works in the PDF. --}}
@php $f = $invoice->facility; $m = fn ($c) => \App\Models\Invoice::money((int) $c); @endphp
<table style="width:100%;border-collapse:collapse;margin-bottom:24px">
    <tr>
        <td style="vertical-align:top;padding:0">
            <div style="font-size:22px;font-weight:700;color:#0f2e33">{{ $f?->name }}</div>
            @if($f?->address)<div style="color:#5b6f72">{{ $f->address }}</div>@endif
            @if($f?->phone)<div style="color:#5b6f72">{{ $f->phone }}</div>@endif
            @if($f?->email)<div style="color:#5b6f72">{{ $f->email }}</div>@endif
        </td>
        <td style="vertical-align:top;text-align:right;padding:0">
            <div style="font-size:13px;letter-spacing:.14em;text-transform:uppercase;color:#0e7c6b;font-weight:700">Invoice</div>
            <div style="font-size:20px;font-weight:700;color:#0f2e33">{{ $invoice->number }}</div>
            <div style="color:#5b6f72">Issued {{ $invoice->issue_date?->format('M j, Y') }}</div>
            @if($invoice->due_date)<div style="color:#5b6f72">Due {{ $invoice->due_date->format('M j, Y') }}</div>@endif
        </td>
    </tr>
</table>
<table style="width:100%;border-collapse:collapse;margin-bottom:20px;table-layout:fixed;word-wrap:break-word;overflow-wrap:anywhere">
    <tr>
        <td style="vertical-align:top;padding:0 12px 0 0;width:50%">
            <div style="font-size:12px;text-transform:uppercase;letter-spacing:.1em;color:#5b6f72;font-weight:700">Bill to</div>
            <div style="font-weight:700">{{ $invoice->bill_to_name }}</div>
            @if($invoice->bill_to_email)<div style="color:#5b6f72">{{ $invoice->bill_to_email }}</div>@endif
        </td>
        <td style="vertical-align:top;padding:0">
            <div style="font-size:12px;text-transform:uppercase;letter-spacing:.1em;color:#5b6f72;font-weight:700">For</div>
            <div style="font-weight:700">{{ $invoice->client?->name }}</div>
            @if($invoice->period_start)<div style="color:#5b6f72">{{ $invoice->period_start->format('M j') }}@if($invoice->period_end) – {{ $invoice->period_end->format('M j, Y') }}@endif</div>@endif
        </td>
    </tr>
</table>
<table style="width:100%;border-collapse:collapse">
    <thead>
        <tr>
            <th style="text-align:left;padding:10px 8px;border-bottom:2px solid #0f2e33;font-size:12px;text-transform:uppercase;letter-spacing:.06em;color:#5b6f72">Description</th>
            <th style="text-align:right;padding:10px 8px;border-bottom:2px solid #0f2e33;font-size:12px;text-transform:uppercase;letter-spacing:.06em;color:#5b6f72">Qty</th>
            <th style="text-align:right;padding:10px 8px;border-bottom:2px solid #0f2e33;font-size:12px;text-transform:uppercase;letter-spacing:.06em;color:#5b6f72">Price</th>
            <th style="text-align:right;padding:10px 8px;border-bottom:2px solid #0f2e33;font-size:12px;text-transform:uppercase;letter-spacing:.06em;color:#5b6f72">Amount</th>
        </tr>
    </thead>
    <tbody>
        @foreach($invoice->items ?? [] as $it)
            <tr>
                <td style="padding:10px 8px;border-bottom:1px solid #dce6e3">{{ $it['description'] }}</td>
                <td style="padding:10px 8px;border-bottom:1px solid #dce6e3;text-align:right">{{ rtrim(rtrim(number_format((float) $it['qty'], 2), '0'), '.') }}</td>
                <td style="padding:10px 8px;border-bottom:1px solid #dce6e3;text-align:right">{{ $m($it['unit_cents']) }}</td>
                <td style="padding:10px 8px;border-bottom:1px solid #dce6e3;text-align:right">{{ $m(round($it['qty'] * $it['unit_cents'])) }}</td>
            </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr><td colspan="3" style="padding:10px 8px;text-align:right;font-weight:700">Total</td><td style="padding:10px 8px;text-align:right;font-weight:700">{{ $m($invoice->total_cents) }}</td></tr>
        @if($invoice->amount_paid_cents)
            <tr><td colspan="3" style="padding:4px 8px;text-align:right;color:#5b6f72">Paid</td><td style="padding:4px 8px;text-align:right;color:#5b6f72">−{{ $m($invoice->amount_paid_cents) }}</td></tr>
        @endif
        <tr><td colspan="3" style="padding:10px 8px;text-align:right;font-size:18px;font-weight:700;color:#0f2e33">Balance due</td><td style="padding:10px 8px;text-align:right;font-size:18px;font-weight:700;color:#0f2e33">{{ $m($invoice->balanceCents()) }}</td></tr>
    </tfoot>
</table>
@if($invoice->notes)
    <p style="margin-top:20px;color:#5b6f72;white-space:pre-line">{{ $invoice->notes }}</p>
@endif
