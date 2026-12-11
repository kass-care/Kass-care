@extends('layouts.legal')
@section('title', 'Please accept the Business Associate Agreement')
@push('head')
<style>
    .accept { position:sticky; bottom:0; background:#fff; border-top:3px solid var(--teal); padding:22px 0 6px; margin-top:32px; }
    .accept h2 { margin-top:0; }
    .row { display:grid; grid-template-columns:1fr 1fr; gap:14px; }
    label { display:block; font-weight:700; font-size:14px; margin:10px 0 4px; color:var(--ink); }
    input[type=text] { width:100%; padding:11px 13px; border:1px solid var(--line); border-radius:10px; font:inherit; }
    .check { display:flex; gap:10px; align-items:flex-start; margin:14px 0; font-size:15px; }
    .check input { width:20px; height:20px; margin-top:3px; accent-color:var(--teal); }
    .btn { background:var(--teal); color:#fff; border:0; border-radius:12px; padding:13px 22px; font-family:inherit; font-weight:700; font-size:16px; cursor:pointer; }
    .btn:hover { background:var(--teal-deep); }
    .err { color:var(--coral); font-size:14px; margin:4px 0 0; }
    .ghost { background:none; border:0; color:var(--muted); text-decoration:underline; cursor:pointer; font:inherit; font-size:14px; }
    @media (max-width:700px) { .row { grid-template-columns:1fr; } }
</style>
@endpush
@section('body')
<div class="wrap" style="grid-template-columns:1fr">
    <article class="doc">
        <div class="plain no-print" style="margin-top:0"><b>One step before you continue:</b> because your account holds patient health information, HIPAA requires KassCare and your organization to have this agreement in place. Please read it, then accept at the bottom. It takes about 5 minutes to read.</div>

        @include('legal.partials.baa-text')

        <form method="POST" action="{{ route('legal.baa.store') }}" class="accept no-print">
            @csrf
            <h2>Accept for your organization</h2>
            <div class="row">
                <div>
                    <label for="signer_name">Your full name</label>
                    <input type="text" id="signer_name" name="signer_name" value="{{ old('signer_name', auth()->user()->name) }}" required maxlength="120">
                    @error('signer_name')<p class="err">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="signer_title">Your title</label>
                    <input type="text" id="signer_title" name="signer_title" value="{{ old('signer_title') }}" placeholder="Owner, Administrator, Physician, Nurse Practitioner…" required maxlength="120">
                    @error('signer_title')<p class="err">{{ $message }}</p>@enderror
                </div>
            </div>
            <label for="organization">Organization or practice name</label>
            <input type="text" id="organization" name="organization" value="{{ old('organization', $organization) }}" required maxlength="190">
            @error('organization')<p class="err">{{ $message }}</p>@enderror

            <label class="check"><input type="checkbox" name="agree" value="1" required>
                <span>I have read this Business Associate Agreement, I am authorized to accept it for the organization named above, and I agree to it. I understand this is an electronic signature.</span></label>
            @error('agree')<p class="err">{{ $message }}</p>@enderror

            <button class="btn" type="submit">Accept and continue</button>
        </form>
        <form method="POST" action="{{ route('logout') }}" class="no-print" style="margin-top:10px">@csrf<button class="ghost" type="submit">Not now, sign out</button></form>
    </article>
</div>
@endsection
