@extends('layouts.app')

@section('content')
@include('kardex._responsive')
<div class="kc-page" style="max-width:980px">
    <div class="kc-page-head kc-noprint">
        <div>
            <h1>Kardex</h1>
            <p class="kc-hint">The one-page summary your caregivers see for {{ $k->client->name }}. It updates by itself when you change the admission, medicines or care plan.@if($k->complete < 100) Admission is {{ $k->complete }}% complete.@endif</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
            <a class="kc-btn kc-btn--ghost" href="{{ route('facility.admissions.step', [$k->client->id, 1]) }}">Edit</a>
            <a class="kc-btn kc-btn--primary" href="{{ route('facility.kardex.pdf', $k->client->id) }}">Print PDF</a>
        </div>
    </div>
    @include('kardex._card', ['k' => $k, 'photoSrc' => $photoSrc])
</div>
@endsection
