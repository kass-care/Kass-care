<style>
.rx { --rx-navy:#0b2545; --rx-navy2:#13315c; --rx-teal:#0f766e; --rx-line:#dbe4ee; --rx-ink:#0f1f33; --rx-mute:#5b6b7f; --rx-bg:#f3f6fa; color:var(--rx-ink); }
.rx-band { background:linear-gradient(135deg,var(--rx-navy) 0%,var(--rx-navy2) 100%); color:#fff; border-radius:16px; padding:22px 24px; margin-bottom:18px; display:flex; gap:16px; align-items:center; justify-content:space-between; flex-wrap:wrap; }
.rx-band h1 { color:#fff; margin:0; font-size:26px; letter-spacing:-.01em; }
.rx-band p { color:#c9d6e8; margin:4px 0 0; font-size:14px; }
.rx-eyebrow { font-size:11px; letter-spacing:.14em; text-transform:uppercase; color:#8fb3d9; font-weight:800; }
.rx-btn { display:inline-flex; align-items:center; gap:6px; border-radius:10px; padding:10px 16px; font-weight:800; font-size:14px; text-decoration:none; border:1px solid transparent; cursor:pointer; line-height:1.2; }
.rx-btn--white { background:#fff; color:var(--rx-navy); }
.rx-btn--primary { background:var(--rx-teal); color:#fff; }
.rx-btn--primary:hover { background:#0b5f58; }
.rx-btn--navy { background:var(--rx-navy); color:#fff; }
.rx-btn--ghost { background:#fff; color:var(--rx-navy); border-color:var(--rx-line); }
.rx-btn--danger { background:#fff; color:#b42318; border-color:#f3c1bd; }
.rx-btn--sm { padding:7px 12px; font-size:13px; }
.rx-stats { display:grid; grid-template-columns:repeat(auto-fit,minmax(170px,1fr)); gap:12px; margin-bottom:16px; }
.rx-stat { background:#fff; border:1px solid var(--rx-line); border-radius:14px; padding:14px 16px; }
.rx-stat b { display:block; font-size:28px; line-height:1; color:var(--rx-navy); }
.rx-stat span { font-size:13px; color:var(--rx-mute); font-weight:600; }
.rx-stat--alert b { color:#b42318; }
.rx-card { background:#fff; border:1px solid var(--rx-line); border-radius:14px; margin-bottom:16px; overflow:hidden; }
.rx-card-h { padding:12px 18px; border-bottom:1px solid var(--rx-line); background:#f8fafc; display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap; }
.rx-card-h h2 { margin:0; font-size:13px; letter-spacing:.08em; text-transform:uppercase; color:var(--rx-navy2); font-weight:800; }
.rx-card-b { padding:16px 18px; }
.rx-tabs { display:flex; gap:4px; border-bottom:2px solid var(--rx-line); margin-bottom:0; flex-wrap:wrap; }
.rx-tabs a { padding:10px 14px; font-weight:800; font-size:14px; color:var(--rx-mute); text-decoration:none; border-bottom:3px solid transparent; margin-bottom:-2px; }
.rx-tabs a[aria-current] { color:var(--rx-navy); border-color:var(--rx-teal); }
.rx-chip { display:inline-flex; align-items:center; gap:6px; border-radius:999px; padding:3px 10px; font-size:12px; font-weight:800; white-space:nowrap; border:1px solid; }
.rx-chip::before { content:""; width:7px; height:7px; border-radius:50%; background:currentColor; }
.rx-chip--amber { background:#fff7e6; color:#8a5300; border-color:#f5d48f; }
.rx-chip--blue { background:#eaf2fd; color:#1d4f91; border-color:#b8d1f3; }
.rx-chip--teal { background:#e6f5f2; color:#0b5f58; border-color:#a9dbd2; }
.rx-chip--green { background:#e8f6ec; color:#1d6b35; border-color:#addcbc; }
.rx-chip--red { background:#fdecea; color:#b42318; border-color:#f3c1bd; }
.rx-chip--gray { background:#f1f4f8; color:#5b6b7f; border-color:#dbe4ee; }
.rx-tag { display:inline-block; font-size:11px; font-weight:800; letter-spacing:.04em; text-transform:uppercase; padding:2px 7px; border-radius:6px; background:#eef2f7; color:var(--rx-navy2); }
.rx-tag--red { background:#fdecea; color:#b42318; }
.rx-row { display:flex; gap:14px; align-items:center; padding:14px 18px; border-top:1px solid var(--rx-line); text-decoration:none; color:inherit; flex-wrap:wrap; }
.rx-row:hover { background:#f8fafc; }
.rx-row:first-child { border-top:0; }
.rx-num { font-family:ui-monospace,SFMono-Regular,Menlo,monospace; font-size:12px; color:var(--rx-mute); font-weight:700; }
.rx-mute { color:var(--rx-mute); font-size:13px; }
.rx-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(160px,1fr)); border-top:1px solid var(--rx-line); border-left:1px solid var(--rx-line); border-radius:12px; overflow:hidden; }
.rx-grid > div { background:#fff; padding:10px 12px; border-right:1px solid var(--rx-line); border-bottom:1px solid var(--rx-line); }
.rx-grid small { display:block; font-size:11px; letter-spacing:.08em; text-transform:uppercase; color:var(--rx-mute); font-weight:800; margin-bottom:2px; }
.rx-grid b { font-size:15px; }
.rx-drug { font-size:24px; font-weight:800; color:var(--rx-navy); letter-spacing:-.01em; }
.rx-sig { background:#f3f8ff; border-left:4px solid var(--rx-navy2); border-radius:8px; padding:12px 14px; margin-top:12px; }
.rx-allergy { background:#fdecea; border:1px solid #f3c1bd; color:#8f1d14; border-radius:10px; padding:10px 14px; font-weight:700; margin-bottom:12px; }
.rx-steps { display:flex; gap:0; margin:4px 0 2px; }
.rx-steps div { flex:1; text-align:center; font-size:11px; font-weight:800; color:#93a3b8; position:relative; padding-top:18px; text-transform:uppercase; letter-spacing:.04em; }
.rx-steps div::before { content:""; position:absolute; top:4px; left:50%; transform:translateX(-50%); width:12px; height:12px; border-radius:50%; background:#dbe4ee; border:2px solid #fff; box-shadow:0 0 0 1px #c5d1df; z-index:1; }
.rx-steps div::after { content:""; position:absolute; top:9px; left:-50%; width:100%; height:3px; background:#dbe4ee; }
.rx-steps div:first-child::after { display:none; }
.rx-steps .done { color:var(--rx-teal); }
.rx-steps .done::before { background:var(--rx-teal); box-shadow:0 0 0 1px var(--rx-teal); }
.rx-steps .done::after { background:var(--rx-teal); }
.rx-steps .now { color:var(--rx-navy); }
.rx-steps .now::before { background:#fff; box-shadow:0 0 0 3px var(--rx-teal); }
.rx-tl { list-style:none; margin:0; padding:0; }
.rx-tl li { display:flex; gap:12px; padding:10px 0; border-top:1px dashed var(--rx-line); }
.rx-tl li:first-child { border-top:0; }
.rx-dot { flex:none; width:30px; height:30px; border-radius:50%; display:grid; place-items:center; font-size:12px; font-weight:800; color:#fff; }
.rx-dot--home { background:#0f766e; } .rx-dot--provider { background:#13315c; } .rx-dot--pharmacy { background:#7c3aed; } .rx-dot--system { background:#94a3b8; }
.rx-note { background:#f8fafc; border:1px solid var(--rx-line); border-radius:8px; padding:8px 10px; margin-top:4px; white-space:pre-line; font-size:14px; }
.rx-field { margin-bottom:12px; }
.rx-field label { display:block; font-size:13px; font-weight:800; color:var(--rx-navy2); margin-bottom:4px; }
.rx-input { font-family:inherit; width:100%; border:1px solid #c5d1df; border-radius:10px; padding:10px 12px; font-size:15px; background:#fff; color:var(--rx-ink); box-sizing:border-box; }
.rx-input:focus { outline:3px solid #b8d1f3; border-color:var(--rx-navy2); }
.rx-form-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(200px,1fr)); gap:0 14px; }
.rx-check { display:flex; gap:8px; align-items:flex-start; font-weight:600; font-size:14px; margin:6px 0; }
.rx-check input { margin-top:3px; width:18px; height:18px; }
.rx-layout { display:grid; grid-template-columns:minmax(0,1.6fr) minmax(0,1fr); gap:16px; align-items:start; }
@media (max-width: 900px) { .rx-layout { grid-template-columns:1fr; } .rx-layout--actions-first > aside { order:-1; } }
@media (max-width: 640px) { .rx-steps div { font-size:0; } .rx-steps div.now { font-size:10px; white-space:nowrap; } }
.rx-flash { border-radius:10px; padding:12px 14px; margin-bottom:14px; font-weight:700; }
.rx-flash--ok { background:#e8f6ec; color:#1d6b35; border:1px solid #addcbc; }
.rx-flash--err { background:#fdecea; color:#b42318; border:1px solid #f3c1bd; }
</style>
