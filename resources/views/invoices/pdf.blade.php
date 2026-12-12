<!DOCTYPE html>
<html><head><meta charset="utf-8"><style>body{font-family:DejaVu Sans, sans-serif;font-size:12px;color:#14272a}</style></head>
<body>
@include('invoices._body')
@if($invoice->status === 'paid')<p style="margin-top:24px;font-size:20px;font-weight:700;color:#0a5e52">PAID{{ $invoice->paid_at ? ' · ' . $invoice->paid_at->timezone(config('app.local_timezone'))->format('M j, Y') : '' }}</p>@endif
</body></html>
