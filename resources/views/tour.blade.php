<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>KassCare tour · Care software for adult family homes</title>
<meta name="description" content="See KassCare in 2 minutes: Kardex, eMAR, pharmacy orders, admissions, care plans and billing for adult family homes, caregivers and providers.">
<meta property="og:type" content="website">
<meta property="og:title" content="KassCare · Care software for adult family homes">
<meta property="og:description" content="Kardex, eMAR, pharmacy, admissions, care plans and billing in one app. Caregivers use it in 6 languages. See the 2-minute tour.">
<meta property="og:image" content="{{ url('/img/tour/og.jpg') }}">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:url" content="{{ url('/tour') }}">
<meta name="twitter:card" content="summary_large_image">
<link rel="icon" href="/favicon.ico">
<style>
*{box-sizing:border-box}
body{margin:0;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Inter,Arial,sans-serif;color:#10302a;background:#f4f8f7;line-height:1.5}
a{color:inherit}
.wrap{max-width:1080px;margin:0 auto;padding:0 20px}
.hero{background:linear-gradient(160deg,#0b2545 0%,#0f4f55 100%);color:#fff;padding:28px 0 56px}
.brand{font-weight:800;font-size:22px;color:#8fd6c8;letter-spacing:-.01em}
.hero h1{font-size:clamp(34px,6vw,56px);line-height:1.08;margin:26px 0 14px;letter-spacing:-.02em}
.hero p{font-size:19px;color:#d4e3ef;max-width:640px;margin:0 0 26px}
.btns{display:flex;gap:10px;flex-wrap:wrap}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;border-radius:12px;padding:14px 20px;font-weight:800;font-size:16px;text-decoration:none;border:2px solid transparent}
.btn-main{background:#2dd4bf;color:#06302b}
.btn-line{border-color:#5f8fb0;color:#fff}
.btn-dark{background:#0f766e;color:#fff}
.chips{display:flex;gap:8px;flex-wrap:wrap;margin-top:26px}
.chip{background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.18);border-radius:999px;padding:6px 12px;font-size:14px;font-weight:700}
section{padding:54px 0;border-bottom:1px solid #dde8e5}
.eyebrow{font-size:12px;letter-spacing:.14em;text-transform:uppercase;color:#0f766e;font-weight:800}
h2{font-size:clamp(26px,4vw,36px);line-height:1.15;margin:8px 0 12px;letter-spacing:-.01em}
.lead{font-size:18px;color:#3d5a54;max-width:620px;margin:0}
.row{display:grid;grid-template-columns:1fr 1fr;gap:40px;align-items:center}
.row.flip .text{order:2}
@media(max-width:820px){.row{grid-template-columns:1fr;gap:22px}.row.flip .text{order:0}}
ul.ticks{list-style:none;padding:0;margin:16px 0 0}
ul.ticks li{padding:6px 0 6px 30px;position:relative;font-size:16px}
ul.ticks li::before{content:"✓";position:absolute;left:0;top:5px;width:22px;height:22px;border-radius:50%;background:#d6f2ec;color:#0f766e;font-weight:900;font-size:13px;display:grid;place-items:center}
.phone{max-width:300px;margin:0 auto;border-radius:34px;background:#111;padding:10px;box-shadow:0 24px 60px rgba(11,37,69,.25)}
.phone img{display:block;width:100%;border-radius:26px}
.screen{border-radius:14px;overflow:hidden;box-shadow:0 24px 60px rgba(11,37,69,.18);border:1px solid #dde8e5;background:#fff}
.screen img{display:block;width:100%}
.phones{display:flex;gap:18px;justify-content:center;flex-wrap:wrap}
.phones .phone{flex:1 1 220px;max-width:260px;margin:0}
.grid3{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:14px;margin-top:24px}
.card{background:#fff;border:1px solid #dde8e5;border-radius:16px;padding:18px}
.card b{display:block;font-size:17px;margin-bottom:4px}
.card span{color:#4c6a64;font-size:15px}
.price{font-size:30px;font-weight:800;color:#0b2545}
.cta{background:#0b2545;color:#fff;text-align:center;border:0}
.cta h2{color:#fff}
.cta p{color:#c9d6e8;font-size:18px;margin:0 auto 22px;max-width:560px}
footer{padding:26px 0;color:#5b6b7f;font-size:14px;text-align:center}
.langs{display:flex;gap:6px;flex-wrap:wrap;margin-top:14px}
.langs span{background:#e6f5f2;color:#0b5f58;border-radius:8px;padding:4px 10px;font-weight:700;font-size:14px}
</style>
</head>
<body>
@php
    $tel = '+12066028000';
    $mail = 'mailto:info@kassmtvusa.com?subject=' . rawurlencode('KassCare demo') . '&body=' . rawurlencode("Hello Gideon,\n\nI'd like a 15-minute KassCare demo.\n\nName:\nHome or practice:\nBest time to call:\n");
    $plans = config('plans', []);
@endphp

<header class="hero">
  <div class="wrap">
    <div class="brand">KassCare</div>
    <h1>Run your adult family home from one app.</h1>
    <p>Kardex, medicines, pharmacy orders, care plans, admissions and billing, built with adult family home owners in Washington. Caregivers use it on their phone.</p>
    <div class="btns">
      <a class="btn btn-main" href="tel:{{ $tel }}">📞 Call for a 15-min demo</a>
      <a class="btn btn-line" href="sms:{{ $tel }}">💬 Text us</a>
      <a class="btn btn-line" href="{{ $mail }}">✉️ Email</a>
    </div>
    <div class="chips">
      <span class="chip">Kardex</span><span class="chip">eMAR</span><span class="chip">Pharmacy</span><span class="chip">Admissions</span><span class="chip">Care plans</span><span class="chip">Inspection binder</span><span class="chip">Billing</span><span class="chip">6 languages</span>
    </div>
  </div>
</header>

<section>
  <div class="wrap row">
    <div class="text">
      <div class="eyebrow">For caregivers</div>
      <h2>Know every resident before you help them.</h2>
      <p class="lead">The Kardex builds itself from the admission. A caregiver opens it on their phone and sees what matters first.</p>
      <ul class="ticks">
        <li>Code status in a big banner (red for DNR)</li>
        <li>Allergies, fall risk and wandering warnings</li>
        <li>Diet, texture, how they move, what helps</li>
        <li>Medicines, care plan and who to call</li>
      </ul>
    </div>
    <div class="phone"><img src="/img/tour/kardex.jpg" alt="Kardex on a caregiver's phone: code status DNR, allergies, fall risk" loading="lazy" width="560" height="1026"></div>
  </div>
</section>

<section>
  <div class="wrap row flip">
    <div class="text">
      <div class="eyebrow">Medicines</div>
      <h2>A safer med pass, every shift.</h2>
      <p class="lead">Caregivers sign each dose on the eMAR. KassCare reminds them to check if an as-needed medicine worked, and counts controlled medicines at shift change.</p>
      <ul class="ticks">
        <li>Doses signed with the time and the caregiver's name</li>
        <li>PRN follow-ups and refused doses recorded</li>
        <li>Stock counts and refill warnings before you run out</li>
      </ul>
    </div>
    <div class="phone"><img src="/img/tour/emar.jpg" alt="eMAR: controlled medicine count and PRN follow-up" loading="lazy" width="560" height="574"></div>
  </div>
</section>

<section>
  <div class="wrap">
    <div class="eyebrow">Pharmacy center</div>
    <h2>The home, the provider and the pharmacy on one page.</h2>
    <p class="lead" style="margin-bottom:22px">Ask for a refill in one tap. The provider signs it, the pharmacy answers on its own secure page, and when the medicine arrives it goes straight into your stock and the eMAR.</p>
    <div class="screen"><img src="/img/tour/pharmacy.jpg" alt="Pharmacy order with progress steps, allergy warning and pharmacy details" loading="lazy" width="1000" height="724"></div>
  </div>
</section>

<section>
  <div class="wrap">
    <div class="eyebrow">Admissions</div>
    <h2>Admit a new resident in 6 simple steps.</h2>
    <p class="lead" style="margin-bottom:22px">Details, contacts and code status, care needs, medicine check, documents and the signed agreement. A checklist shows what is still missing.</p>
    <div class="screen"><img src="/img/tour/admissions.jpg" alt="Admissions list with percent complete and missing items for each resident" loading="lazy" width="1000" height="694"></div>
  </div>
</section>

<section>
  <div class="wrap">
    <div class="eyebrow">And much more</div>
    <h2>Everything your home runs on.</h2>
    <div class="grid3">
      <div class="card"><b>Care plans and checklists</b><span>Negotiated care plans with e-signatures. Caregivers tick off care each shift.</span></div>
      <div class="card"><b>Missed-care alerts</b><span>You hear when a check, dose or follow-up is late, not at inspection.</span></div>
      <div class="card"><b>Inspection binder</b><span>One click prints each resident's records and the home's binder.</span></div>
      <div class="card"><b>Visits and check-ins</b><span>Caregivers check in at the home with their phone.</span></div>
      <div class="card"><b>Family portal and invoices</b><span>Families see updates and pay invoices online.</span></div>
      <div class="card"><b>Provider tools and claims</b><span>Visit notes, prescriptions and insurance claims for providers.</span></div>
    </div>
    <div class="row" style="margin-top:40px">
      <div class="text">
        <h2 style="font-size:26px">Caregivers use it in their own language.</h2>
        <p class="lead">Each caregiver picks their language on the Today screen.</p>
        <div class="langs"><span>English</span><span>Español</span><span>Kiswahili</span><span>Soomaali</span><span>Русский</span><span>Tiếng Việt</span></div>
      </div>
      <div class="phone"><img src="/img/tour/today.jpg" alt="Caregiver Today screen with language picker" loading="lazy" width="560" height="1026"></div>
    </div>
  </div>
</section>

@if($plans)
<section>
  <div class="wrap">
    <div class="eyebrow">Simple pricing</div>
    <h2>30 days free. Then one simple monthly price.</h2>
    <div class="grid3">
      @foreach($plans as $plan)
        @if(! empty($plan['price_label']) && ! empty($plan['name']))
          <div class="card"><b>{{ $plan['name'] }}</b><div class="price">{{ $plan['price_label'] }}</div>
            @if(! empty($plan['features']))<span>{{ implode(' · ', array_slice((array) $plan['features'], 0, 3)) }}</span>@endif</div>
        @endif
      @endforeach
    </div>
  </div>
</section>
@endif

<section class="cta">
  <div class="wrap">
    <h2>See it with your own home in mind.</h2>
    <p>15 minutes on the phone or a video call. We'll walk through a demo home with sample residents.</p>
    <div class="btns" style="justify-content:center">
      <a class="btn btn-main" href="tel:{{ $tel }}">📞 (206) 602-8000</a>
      <a class="btn btn-line" href="{{ $mail }}">✉️ Ask for a demo</a>
      <a class="btn btn-line" href="{{ url('/register-facility') }}">Start a free trial</a>
    </div>
  </div>
</section>

<footer>
  KassCare by KASS MTV USA LLC · Vancouver, WA · <a href="{{ url('/login') }}">Sign in</a>
</footer>
</body>
</html>
