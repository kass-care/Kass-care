@extends('layouts.app')

@section('content')
@include('kardex._responsive')
<div class="kc-page" style="max-width:980px">
    <div class="kc-page-head kc-noprint">
        <div><h1>{{ __('Kardex') }}</h1></div>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
            <a class="kc-btn kc-btn--ghost" href="{{ route('caregiver.kardex.index') }}">{{ __('All residents') }}</a>
            <a class="kc-btn kc-btn--primary" href="{{ route('caregiver.care-tasks.show', $k->client->id) }}">{{ __('Care checklist') }}</a>
        </div>
    </div>
    @include('kardex._card', ['k' => $k, 'photoSrc' => $photoSrc])
</div>
@endsection
