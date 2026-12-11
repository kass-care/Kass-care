{{-- The care plan itself. Used by the office view, the printout and the caregiver view. --}}
@php
    $labels = ['needs' => 'Needs help with', 'can_do' => 'Can do', 'preferences' => 'Preferences', 'support' => 'How staff help', 'who' => 'Who', 'how_often' => 'How often'];
    $filled = collect(config('care_plan.sections'))->filter(fn ($v, $k) => array_filter($plan->section($k)));
@endphp
<div class="kc-cp">
    <div class="kc-cp-head">
        <div>
            <div class="kc-cp-eyebrow">Negotiated Care Plan · {{ $plan->plan_type === 'preliminary' ? 'Preliminary' : 'Full' }} · Version {{ $plan->version }}</div>
            <h2 class="kc-cp-name">{{ $resident->name }}</h2>
            <div class="kc-list-sub">
                @if($resident->date_of_birth) Born {{ \Illuminate\Support\Carbon::parse($resident->date_of_birth)->format('M j, Y') }} · @endif
                @if($resident->room) Room {{ $resident->room }} · @endif
                @if($plan->move_in_date) Moved in {{ $plan->move_in_date->format('M j, Y') }} @endif
            </div>
        </div>
        <div class="kc-cp-status">
            <span class="kc-pill {{ $plan->status === 'active' ? 'kc-pill--completed' : ($plan->status === 'draft' ? 'kc-pill--in_progress' : '') }}">{{ ucfirst($plan->status) }}</span>
            @if($plan->effective_date)<div class="kc-list-sub">Effective {{ $plan->effective_date->format('M j, Y') }}</div>@endif
            @if($plan->next_review_date)<div class="kc-list-sub">Review by {{ $plan->next_review_date->format('M j, Y') }}</div>@endif
        </div>
    </div>

    @if($resident->allergies)
        <div class="kc-callout" style="border-color:var(--kc-coral);background:var(--kc-coral-soft)"><b>Allergies:</b> {{ $resident->allergies }}</div>
    @endif

    <dl class="kc-cp-grid">
        @if($plan->participants)<div><dt>Took part</dt><dd>{{ $plan->participants }}</dd></div>@endif
        @if($plan->review_reason)<div><dt>Reason</dt><dd>{{ $plan->review_reason }}</dd></div>@endif
        @if($plan->medication_support)<div><dt>Medications</dt><dd>{{ config('care_plan.medication_support.' . $plan->medication_support) }}</dd></div>@endif
        @if($plan->resident_strengths)<div><dt>Strengths</dt><dd>{!! nl2br(e($plan->resident_strengths)) !!}</dd></div>@endif
        @if($plan->resident_goals)<div><dt>Goals</dt><dd>{!! nl2br(e($plan->resident_goals)) !!}</dd></div>@endif
    </dl>

    @forelse($filled as $key => [$title])
        @php $s = $plan->section($key); @endphp
        <section class="kc-cp-section">
            <h3>{{ $title }}</h3>
            <dl class="kc-cp-grid">
                @foreach($labels as $f => $l)
                    @if(($s[$f] ?? '') !== '')<div><dt>{{ $l }}</dt><dd>{!! nl2br(e($s[$f])) !!}</dd></div>@endif
                @endforeach
            </dl>
        </section>
    @empty
        <p class="kc-hint">No care areas filled in yet.</p>
    @endforelse

    @foreach(['emergency_evacuation' => 'Emergency evacuation', 'advance_directives' => 'Advance directives and decision maker', 'other_notes' => 'Other things staff must know'] as $f => $l)
        @if($plan->$f)<section class="kc-cp-section"><h3>{{ $l }}</h3><p>{!! nl2br(e($plan->$f)) !!}</p></section>@endif
    @endforeach

    @if($plan->isSigned())
        <div class="kc-cp-sign">
            <div><b>Adult family home</b><br>{{ $plan->provider_signed_name }}<br><span class="kc-list-sub">Signed {{ $plan->provider_signed_at->timezone(config('app.local_timezone'))->format('M j, Y g:i A') }}</span></div>
            <div><b>Resident or representative</b><br>{{ $plan->resident_signed_name }} ({{ $plan->resident_signed_relationship }})<br><span class="kc-list-sub">Signed {{ $plan->resident_signed_at->timezone(config('app.local_timezone'))->format('M j, Y g:i A') }}</span></div>
        </div>
    @endif
</div>
<style>
    .kc-cp-head { display:flex; justify-content:space-between; gap:16px; flex-wrap:wrap; padding:20px; border-bottom:1px solid var(--kc-line); }
    .kc-cp-eyebrow { text-transform:uppercase; letter-spacing:.12em; font-size:12px; font-weight:700; color:var(--kc-teal); }
    .kc-cp-name { font-size:26px; margin:4px 0; color:var(--kc-ink); }
    .kc-cp-status { text-align:right; }
    .kc-cp .kc-callout { margin:16px 20px 0; }
    .kc-cp-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(240px,1fr)); gap:12px 24px; margin:0; padding:16px 20px; }
    .kc-cp-grid dt { font-size:12px; text-transform:uppercase; letter-spacing:.08em; color:var(--kc-muted); font-weight:700; }
    .kc-cp-grid dd { margin:2px 0 0; }
    .kc-cp-section { border-top:1px solid var(--kc-line); }
    .kc-cp-section h3 { margin:16px 20px 0; font-size:17px; color:var(--kc-ink); }
    .kc-cp-section > p { margin:8px 20px 16px; }
    .kc-cp-sign { display:grid; grid-template-columns:1fr 1fr; gap:16px; padding:20px; border-top:2px solid var(--kc-ink); }
    @media print { .kc-sidebar, .kc-topbar, .no-print, .kc-skip { display:none !important; } .kc-main, .kc-page { margin:0 !important; padding:0 !important; } .kc-card { border:0 !important; box-shadow:none !important; } details { display:block; } }
</style>
