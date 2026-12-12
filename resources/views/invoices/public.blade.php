<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Invoice {{ $invoice->number }} · {{ $invoice->facility?->name }}</title>
    <link rel="icon" type="image/png" sizes="192x192" href="/icons/kasscare-192.png">
    <link href="https://fonts.bunny.net/css?family=atkinson-hyperlegible:400,700&display=swap" rel="stylesheet">
    <style>
        body { margin:0; background:#f5f8f7; color:#14272a; font:16px/1.55 "Atkinson Hyperlegible", system-ui, sans-serif; }
        .wrap { max-width:760px; margin:0 auto; padding:28px 16px 60px; }
        .card { background:#fff; border:1px solid #dce6e3; border-radius:18px; padding:28px; }
        .pay { margin:18px 0; padding:20px; border-radius:16px; background:#0f2e33; color:#fff; display:flex; gap:16px; align-items:center; justify-content:space-between; flex-wrap:wrap; }
        .pay b { font-size:26px; }
        .btn { display:inline-block; border:0; border-radius:999px; padding:14px 26px; font:700 17px inherit; font-family:inherit; cursor:pointer; text-decoration:none; }
        .btn-pay { background:#7fd3bf; color:#0f2e33; }
        .btn-ghost { background:transparent; color:#0a5e52; border:1.5px solid #dce6e3; padding:10px 18px; font-size:15px; }
        .note { padding:14px 18px; border-radius:12px; margin-bottom:16px; font-weight:700; }
        .ok { background:#e3f1ec; color:#0a5e52; } .err { background:#fbe6e2; color:#9a2c1b; } .wait { background:#fff4dc; color:#8a5a10; }
        .foot { text-align:center; color:#5b6f72; font-size:13px; margin-top:24px; }
        @media print { .pay, .no-print { display:none !important; } body { background:#fff; } .card { border:0; } }
    </style>
</head>
<body>
<main class="wrap">
    @if(session('error'))<div class="note err" role="alert">{{ session('error') }}</div>@endif
    @if($invoice->status === 'paid')
        <div class="note ok" role="status">✓ Paid{{ $invoice->paid_at ? ' on ' . $invoice->paid_at->timezone(config('app.local_timezone'))->format('F j, Y') : '' }}. Thank you!</div>
    @elseif(session('processing'))
        <div class="note wait" role="status">Thank you! Your bank payment is processing. It usually takes 3–5 business days to finish.</div>
    @elseif($invoice->status === 'void')
        <div class="note err" role="status">This invoice was cancelled. You do not need to pay it.</div>
    @endif

    @if($invoice->status === 'sent' && $invoice->balanceCents() > 0)
        <div class="pay">
            <div>
                <div style="opacity:.8">Amount due{{ $invoice->due_date ? ' by ' . $invoice->due_date->format('M j, Y') : '' }}</div>
                <b>{{ \App\Models\Invoice::money($invoice->balanceCents()) }}</b>
            </div>
            @if($invoice->facility?->stripe_connect_ready && ! session('processing'))
                <form method="POST" action="{{ route('invoices.public.pay', $invoice->public_token) }}">
                    @csrf
                    <button class="btn btn-pay" type="submit">Pay securely online</button>
                </form>
            @else
                <div style="max-width:300px;opacity:.9">Please pay {{ $invoice->facility?->name }} directly{{ $invoice->facility?->phone ? ' — call ' . $invoice->facility->phone : '' }}.</div>
            @endif
        </div>
    @endif

    <div class="card">@include('invoices._body')</div>

    <div class="no-print" style="display:flex;gap:10px;margin-top:16px;flex-wrap:wrap">
        <a class="btn btn-ghost" href="{{ route('invoices.public.pdf', $invoice->public_token) }}">Download PDF</a>
        <button class="btn btn-ghost" type="button" onclick="window.print()">Print</button>
    </div>
    <p class="foot">Card and bank payments are handled by Stripe and go directly to {{ $invoice->facility?->name }}. Billing software by KassCare.</p>
</main>
</body>
</html>
