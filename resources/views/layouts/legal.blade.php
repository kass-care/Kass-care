<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0f2e33">
    <title>@yield('title') | KassCare</title>
    <link rel="icon" type="image/png" sizes="192x192" href="/icons/kasscare-192.png">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=atkinson-hyperlegible:400,400i,700|bricolage-grotesque:500,600,700&display=swap" rel="stylesheet">
    <style>
        :root { --ink:#0f2e33; --teal:#0e7c6b; --teal-deep:#0a5e52; --mint:#e3f1ec; --paper:#f5f8f7; --line:#dce6e3; --text:#14272a; --muted:#5b6f72; --coral:#d64933; }
        * { box-sizing: border-box; }
        body { margin:0; background:var(--paper); color:var(--text); font:17px/1.65 "Atkinson Hyperlegible", system-ui, sans-serif; }
        a { color:var(--teal-deep); }
        .bar { background:var(--ink); color:#fff; }
        .bar-in { max-width:1080px; margin:0 auto; padding:16px 24px; display:flex; align-items:center; justify-content:space-between; gap:16px; flex-wrap:wrap; }
        .brand { color:#fff; text-decoration:none; font:700 20px "Bricolage Grotesque", sans-serif; letter-spacing:-.01em; }
        .brand span { color:#7fd3bf; }
        .bar nav a { color:#cfe7df; text-decoration:none; margin-left:18px; font-size:15px; }
        .bar nav a[aria-current] { color:#fff; text-decoration:underline; text-underline-offset:5px; }
        .wrap { max-width:1080px; margin:0 auto; padding:40px 24px 72px; display:grid; grid-template-columns:240px 1fr; gap:40px; }
        .toc { position:sticky; top:24px; align-self:start; font-size:14px; }
        .toc b { display:block; text-transform:uppercase; letter-spacing:.14em; font-size:11px; color:var(--muted); margin-bottom:10px; }
        .toc a { display:block; padding:5px 0; color:var(--muted); text-decoration:none; }
        .toc a:hover { color:var(--ink); }
        .doc { background:#fff; border:1px solid var(--line); border-radius:18px; padding:48px 56px; }
        .eyebrow { text-transform:uppercase; letter-spacing:.18em; font-size:12px; color:var(--teal); font-weight:700; margin:0 0 8px; }
        h1 { font:700 40px/1.1 "Bricolage Grotesque", sans-serif; color:var(--ink); margin:0 0 14px; letter-spacing:-.02em; }
        h2 { font:600 22px/1.3 "Bricolage Grotesque", sans-serif; color:var(--ink); margin:40px 0 10px; padding-top:8px; }
        h3 { font-size:17px; margin:22px 0 6px; color:var(--ink); }
        .meta { display:flex; flex-wrap:wrap; gap:10px; margin:0 0 26px; }
        .meta span { background:var(--mint); color:var(--teal-deep); border-radius:999px; padding:4px 14px; font-size:14px; }
        .lead { font-size:19px; color:var(--muted); }
        .plain { background:var(--paper); border-left:4px solid var(--teal); border-radius:10px; padding:14px 18px; margin:16px 0; font-size:16px; }
        .plain b { color:var(--ink); }
        ol, ul { padding-left:22px; }
        li { margin:6px 0; }
        table { width:100%; border-collapse:collapse; font-size:15px; margin:12px 0; }
        th, td { text-align:left; padding:10px 12px; border-bottom:1px solid var(--line); vertical-align:top; }
        th { color:var(--muted); font-weight:700; font-size:13px; text-transform:uppercase; letter-spacing:.06em; }
        .sign { margin-top:40px; border-top:2px solid var(--ink); padding-top:20px; display:grid; grid-template-columns:1fr 1fr; gap:28px; font-size:15px; }
        .sign div { border:1px solid var(--line); border-radius:12px; padding:16px; }
        .foot { text-align:center; color:var(--muted); font-size:14px; padding:0 24px 48px; }
        .print { float:right; background:var(--ink); color:#fff; border:0; border-radius:999px; padding:8px 16px; font:inherit; font-size:14px; cursor:pointer; }
        @media (max-width: 860px) { .wrap { grid-template-columns:1fr; } .toc { position:static; } .doc { padding:28px 22px; } h1 { font-size:32px; } .sign { grid-template-columns:1fr; } }
        @media print { .bar, .toc, .foot, .print, .no-print { display:none !important; } body { background:#fff; font-size:12pt; } .wrap { display:block; padding:0; } .doc { border:0; padding:0; } h2 { break-after:avoid; } }
    </style>
    @stack('head')
</head>
<body>
<header class="bar">
    <div class="bar-in">
        <a class="brand" href="{{ url('/') }}">KASS<span>Care</span></a>
        <nav aria-label="Legal documents">
            <a href="{{ route('terms') }}" @if(request()->routeIs('terms')) aria-current="page" @endif>Terms</a>
            <a href="{{ route('privacy') }}" @if(request()->routeIs('privacy')) aria-current="page" @endif>Privacy</a>
            <a href="{{ route('legal.baa') }}" @if(request()->routeIs('legal.baa*')) aria-current="page" @endif>Business Associate Agreement</a>
        </nav>
    </div>
</header>

@yield('body')

<p class="foot">{{ config('legal.company') }} · {{ config('legal.address') }} · {{ config('legal.phone') }} · <a href="mailto:{{ config('legal.email') }}">{{ config('legal.email') }}</a></p>
</body>
</html>
