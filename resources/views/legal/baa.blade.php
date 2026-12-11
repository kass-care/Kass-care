@extends('layouts.legal')
@section('title', 'Business Associate Agreement')
@section('body')
<div class="wrap">
    <nav class="toc" aria-label="Sections">
        <b>Sections</b>
        <a href="#parties">1. Who it is between</a>
        <a href="#definitions">2. Words used</a>
        <a href="#obligations">3. What KassCare promises</a>
        <a href="#uses">4. How PHI may be used</a>
        <a href="#breach">5. Incidents and breaches</a>
        <a href="#customer">6. What you promise</a>
        <a href="#term">7. Term and ending</a>
        <a href="#general">8. General</a>
    </nav>
    <article class="doc">
        <button class="print" onclick="window.print()">Print or save as PDF</button>
        @include('legal.partials.baa-text')

        @if(!empty($acceptance))
            <div class="sign">
                <div><b>Business Associate</b><br>{{ config('legal.company') }} (KassCare)<br>{{ config('legal.address') }}</div>
                <div><b>Customer</b><br>{{ $acceptance->organization }}<br>
                    Accepted electronically by {{ $acceptance->signer_name }}@if($acceptance->signer_title), {{ $acceptance->signer_title }}@endif<br>
                    {{ $acceptance->accepted_at->timezone(config('app.local_timezone'))->format('F j, Y g:i A T') }} · version {{ $acceptance->version }}</div>
            </div>
        @else
            <p class="no-print" style="margin-top:36px">KassCare account owners accept this agreement inside the app when they sign up, or on their next sign-in. You can also print this page and keep it with your HIPAA records.</p>
        @endif
    </article>
</div>
@endsection
