@extends('layouts.app')

@section('content')
<div class="kc-page">
    <div class="kc-page-head">
        <div>
            <h1>Edit provider round</h1>
            <p class="kc-hint">Track how often a provider must visit each facility, and when the next round is due.</p>
        </div>
        <a class="kc-btn kc-btn--ghost" href="{{ route('facility-provider-cycles.index') }}">Back to rounds</a>
    </div>
    <form method="POST" action="{{ route('facility-provider-cycles.update', $cycle) }}" class="kc-card" style="max-width:860px">
        @csrf
        @method('PUT')
        <div class="kc-card-head"><h2>Round details</h2></div>
        @include('facility-provider-cycles._form')
        <div class="kc-form" style="padding-top:0"><button class="kc-btn kc-btn--primary" type="submit">Save changes</button></div>
    </form>
</div>
@endsection
