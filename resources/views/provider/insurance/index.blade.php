@extends('layouts.app')

@section('title', 'Insurance · ' . $patientName)

@section('content')
<div class="kc-page">
    <div class="kc-page-head">
        <div>
            <h1>Insurance: {{ $patientName }}</h1>
            <p>Who pays for this patient's care. Claims bill the active primary insurance.</p>
        </div>
        <a class="kc-btn kc-btn--ghost" href="{{ route('provider.patients.workspace', $patient->id) }}">Back to patient</a>
    </div>

    <div class="kc-grid kc-grid--2-1">
        <section class="kc-card" aria-labelledby="ins-title">
            <div class="kc-card-head"><h2 id="ins-title">On file</h2></div>
            @if($insurances->isEmpty())
                <div class="kc-empty"><strong>No insurance yet</strong>Add it from the patient's insurance card using the form.</div>
            @else
                @foreach($insurances as $ins)
                    <details style="border-top:1px solid var(--kc-line);padding:14px 20px" @if($errors->any() && old('editing') == $ins->id) open @endif>
                        <summary style="cursor:pointer;list-style:none">
                            <strong>{{ $ins->payer_name }}</strong>
                            <span class="kc-pill {{ $ins->isCurrent() ? 'kc-pill--completed' : 'kc-pill--missed' }}" style="margin-left:6px">{{ $ins->isCurrent() ? ucfirst($ins->priority) : 'Ended' }}</span>
                            <p class="kc-list-sub">{{ \App\Models\PatientInsurance::PLAN_TYPES[$ins->plan_type] ?? $ins->plan_type }} · Member ID {{ $ins->member_id }}@if($ins->group_number) · Group {{ $ins->group_number }}@endif</p>
                            @if($ins->eligibility_checked_at)
                                <p class="kc-list-sub">
                                    <span class="kc-pill {{ $ins->eligibility_status === 'active' ? 'kc-pill--completed' : ($ins->eligibility_status === 'inactive' ? 'kc-pill--missed' : 'kc-pill--in_progress') }}">
                                        Coverage {{ ['active' => 'active', 'inactive' => 'NOT active', 'unknown' => 'unclear'][$ins->eligibility_status] ?? 'unknown' }}
                                    </span>
                                    {{ $ins->eligibility_summary }}
                                </p>
                            @endif
                            <p class="kc-list-sub">Tap to edit</p>
                        </summary>
                        <form method="POST" action="{{ route('provider.insurance.update', [$patient, $ins]) }}" class="kc-form" style="padding:12px 0 0">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="editing" value="{{ $ins->id }}">
                            @include('provider.insurance._fields', ['ins' => $ins, 'prefix' => 'e' . $ins->id . '_'])
                            <div style="display:flex;gap:8px;flex-wrap:wrap">
                                <button type="submit" class="kc-btn kc-btn--primary kc-btn--sm">Save changes</button>
                            </div>
                        </form>
                        @if($ins->is_active)
                            <form method="POST" action="{{ route('provider.insurance.check', [$patient, $ins]) }}" style="margin-top:8px">
                                @csrf
                                <button type="submit" class="kc-btn kc-btn--primary kc-btn--sm">Check coverage now</button>
                            </form>
                            <form method="POST" action="{{ route('provider.insurance.end', [$patient, $ins]) }}" style="margin-top:8px"
                                  onsubmit="return confirm('End this insurance? It stays in the history but will no longer be billed.');">
                                @csrf
                                <button type="submit" class="kc-btn kc-btn--ghost kc-btn--sm">End this insurance</button>
                            </form>
                        @endif
                    </details>
                @endforeach
            @endif
        </section>

        <section class="kc-card" aria-labelledby="add-title">
            <div class="kc-card-head"><h2 id="add-title">Add insurance</h2></div>
            <form method="POST" action="{{ route('provider.insurance.store', $patient) }}" class="kc-form">
                @csrf
                @include('provider.insurance._fields', ['ins' => null, 'prefix' => 'n_'])
                <button type="submit" class="kc-btn kc-btn--primary kc-btn--block">Save insurance</button>
            </form>
        </section>
    </div>
</div>
@endsection
