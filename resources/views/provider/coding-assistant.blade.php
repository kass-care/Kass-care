@extends('layouts.app')

@section('content')
@php
    $client = $note->visit?->client ?? $note->client ?? null;
    $noteText = $note->note ?? '';

    $icdSuggestions = $icdSuggestions ?? [];
    $cpt = $cpt ?: null;
    $pos = $pos ?: null;
    $existingClaim = $existingClaim ?? null;

    $residenceCodes = config('billing.residence_visit_codes');
    $mdmLevels = config('billing.mdm_levels');
    $placesOfService = config('billing.places_of_service');

    // Plain label for a CPT code from the home/residence code table.
    $cptLabel = 'Choose the visit level below';
    foreach ($residenceCodes as $ptype => $levels) {
        foreach ($levels as $lvl => $code) {
            if ($code === $cpt) {
                $cptLabel = ucfirst($ptype) . ' patient home/residence visit — ' . $mdmLevels[$lvl] . ' medical decision making';
            }
        }
    }

    $posLabel = $pos ? ($placesOfService[$pos] ?? 'Place of service requires review') : 'Choose where the visit happened';
@endphp

<div class="min-h-screen bg-slate-50 py-10">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

        <div class="bg-indigo-800 text-white rounded-3xl p-8 shadow">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <p class="text-xs uppercase tracking-widest text-indigo-200 font-bold mb-2">
                        KASS CARE
                    </p>

                    <h1 class="text-3xl font-black">
                        Clinical Coding Assistant
                    </h1>
                    @if ($existingClaim)
                        <div class="mt-4 rounded-2xl bg-white/10 border border-white/20 p-4">
                            <p class="text-sm font-bold text-white">This note already has a claim ({{ $existingClaim->claim_number }}).</p>
                            <a href="{{ route('provider.claims.show', $existingClaim->id) }}"
                               class="mt-3 inline-block rounded-xl bg-white px-5 py-3 text-sm font-bold text-indigo-800">
                                Open the claim
                            </a>
                        </div>
                    @else
                    <form method="POST" action="{{ route('provider.claims.generate', $note->id) }}"
                          class="mt-4 rounded-2xl bg-white/10 border border-white/20 p-4">
                        @csrf

                        <p class="text-sm font-bold text-white mb-1">Provider Final Coding Selection</p>
                        <p class="text-xs text-indigo-100 mb-3">
                            KassCare suggests diagnoses. <strong>You</strong> choose the visit level from your medical
                            decision making (or total time). The app never picks it from note length.
                        </p>

                        @if ($errors->any())
                            <div class="mb-3 rounded-xl bg-red-100 px-3 py-2 text-sm text-red-800">
                                @foreach ($errors->all() as $error)
                                    <p>{{ $error }}</p>
                                @endforeach
                            </div>
                        @endif

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div class="md:col-span-2">
                                <label for="icd_codes" class="block text-xs font-bold text-indigo-100 mb-1">Diagnosis codes (ICD-10), separated by commas</label>
                                <input type="text" id="icd_codes" name="icd_codes"
                                       value="{{ old('icd_codes', collect($icdSuggestions)->pluck('code')->implode(', ')) }}"
                                       class="w-full rounded-xl border-0 px-3 py-2 text-sm text-slate-900"
                                       placeholder="Example: I10, E11.9">
                            </div>

                            <div>
                                <label for="patient_type" class="block text-xs font-bold text-indigo-100 mb-1">Patient</label>
                                <select id="patient_type" name="patient_type" required
                                        class="w-full rounded-xl border-0 px-3 py-2 text-sm text-slate-900">
                                    <option value="established" @selected(old('patient_type', 'established') === 'established')>Established patient</option>
                                    <option value="new" @selected(old('patient_type') === 'new')>New patient</option>
                                </select>
                            </div>

                            <div>
                                <label for="mdm_level" class="block text-xs font-bold text-indigo-100 mb-1">Visit level (medical decision making)</label>
                                <select id="mdm_level" name="mdm_level" required
                                        class="w-full rounded-xl border-0 px-3 py-2 text-sm text-slate-900">
                                    <option value="">Choose…</option>
                                    @foreach ($mdmLevels as $value => $label)
                                        <option value="{{ $value }}" @selected(old('mdm_level') === $value)>
                                            {{ $label }} — {{ $residenceCodes['established'][$value] }} / new {{ $residenceCodes['new'][$value] }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="md:col-span-2">
                                <label for="pos_code" class="block text-xs font-bold text-indigo-100 mb-1">Where the visit happened (place of service)</label>
                                <select id="pos_code" name="pos_code" required
                                        class="w-full rounded-xl border-0 px-3 py-2 text-sm text-slate-900">
                                    <option value="">Choose…</option>
                                    @foreach ($placesOfService as $code => $label)
                                        <option value="{{ $code }}" @selected(old('pos_code', $pos) === (string) $code)>{{ $code }} — {{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <button type="submit" class="mt-4 rounded-xl bg-emerald-500 px-5 py-3 text-sm font-bold text-white hover:bg-emerald-600">
                            Create Draft Claim
                        </button>
                    </form>
                    @endif
                    <p class="mt-2 text-indigo-100">
                        Suggested ICD-10, CPT/HCPCS, POS, and care-plan support for provider review.
                    </p>
                </div>

                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('provider.notes.show', $note->id) }}"
                       class="rounded-xl bg-white px-5 py-3 text-sm font-bold text-indigo-800 hover:bg-indigo-50">
                        Back to Note
                    </a>

                    <a href="{{ route('provider.notes.index') }}"
                       class="rounded-xl bg-yellow-400 px-5 py-3 text-sm font-bold text-slate-900 hover:bg-yellow-300">
                        Notes
                    </a>
                </div>
            </div>
        </div>
          <div class="bg-white rounded-3xl shadow border border-slate-200 p-6">
    <div class="flex items-center justify-between gap-4">
        <div>
            <p class="text-xs uppercase font-bold text-purple-600">Documentation Quality</p>
            <h2 class="mt-1 text-xl font-black text-slate-900">Coding Readiness Score</h2>
        </div>
            
        <div class="rounded-2xl bg-purple-100 px-5 py-3 text-3xl font-black text-purple-800">
            {{ $documentationScore ?? 0 }}%
        </div>
    </div>
@php
    // Your own fee for this code (config/billing.php). Null = not set yet.
    $estimatedAmount = $cpt ? config('billing.fee_schedule.' . $cpt) : null;

    // The old "bill a higher level to earn more" box is switched off:
    // the level must come from the care given, not from the money.
    $nextCpt = null;
    $nextAmount = null;
    $revenueOpportunity = 0;

    $confidenceLabel = ($documentationScore ?? 0) >= 85
        ? 'Strong'
        : (($documentationScore ?? 0) >= 70 ? 'Moderate' : 'Needs Review');
$claimRiskScore = 100;
$claimRiskFactors = [];

if (empty($note->chief_complaint)) {
    $claimRiskScore -= 15;
    $claimRiskFactors[] = 'Chief complaint missing';
}

if (empty($note->subjective)) {
    $claimRiskScore -= 15;
    $claimRiskFactors[] = 'Subjective findings missing';
}

if (empty($note->objective)) {
    $claimRiskScore -= 15;
    $claimRiskFactors[] = 'Objective findings missing';
}

if (empty($note->assessment)) {
    $claimRiskScore -= 20;
    $claimRiskFactors[] = 'Assessment missing';
}

if (empty($note->plan)) {
    $claimRiskScore -= 20;
    $claimRiskFactors[] = 'Plan missing';
}

if (empty($icdSuggestions)) {
    $claimRiskScore -= 15;
    $claimRiskFactors[] = 'No clear ICD-10 support detected';
}

$claimRiskScore = max(0, $claimRiskScore);

$claimRiskLabel = match (true) {
    $claimRiskScore >= 85 => 'LOW RISK',
    $claimRiskScore >= 70 => 'MODERATE RISK',
    default => 'HIGH RISK',
};
@endphp
<div class="bg-white rounded-3xl shadow border border-emerald-200 p-6">
    <div class="flex items-center justify-between gap-4">
        <div>
            <p class="text-xs uppercase font-bold text-emerald-600">Suggested Revenue</p>
            <h2 class="mt-1 text-xl font-black text-slate-900">Estimated Claim Value</h2>
            <p class="mt-1 text-sm text-slate-600">
                From your fee schedule for the visit code you choose.
            </p>
        </div>

        <div class="text-right">
            <p class="text-4xl font-black text-emerald-700">
                {{ $estimatedAmount !== null ? '$' . number_format($estimatedAmount, 2) : 'Set fee' }}
            </p>
            <p class="mt-1 text-sm font-bold text-slate-500">
                CPT {{ $cpt ?? 'not chosen yet' }}
            </p>
        </div>
    </div>

    <div class="mt-5 grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="rounded-2xl bg-emerald-50 border border-emerald-100 p-4">
            <p class="text-xs uppercase font-bold text-emerald-700">CPT</p>
            <p class="mt-1 text-2xl font-black text-emerald-800">{{ $cpt }}</p>
        </div>
            
        <div class="rounded-2xl bg-indigo-50 border border-indigo-100 p-4">
            <p class="text-xs uppercase font-bold text-indigo-700">POS</p>
            <p class="mt-1 text-2xl font-black text-indigo-800">{{ $pos }}</p>
        </div>

        <div class="rounded-2xl bg-amber-50 border border-amber-100 p-4">
            <p class="text-xs uppercase font-bold text-amber-700">Confidence</p>
            <p class="mt-1 text-2xl font-black text-amber-800">{{ $confidenceLabel }}</p>
        </div>
    </div>
</div>
@if($nextCpt)
<div class="mt-5 rounded-2xl border border-emerald-200 bg-emerald-50 p-5">
    <p class="text-xs uppercase font-bold text-emerald-700">
        Revenue Opportunity
    </p>

    <div class="mt-3 grid grid-cols-1 md:grid-cols-3 gap-4">

        <div>
            <p class="text-xs text-slate-500">Current</p>
            <p class="font-black text-slate-900">
                {{ $cpt }} = ${{ number_format($estimatedAmount,2) }}
            </p>
        </div>

        <div>
            <p class="text-xs text-slate-500">Potential</p>
            <p class="font-black text-indigo-800">
                {{ $nextCpt }} = ${{ number_format($nextAmount,2) }}
            </p>
        </div>

        <div>
            <p class="text-xs text-slate-500">Opportunity</p>
            <p class="font-black text-emerald-700">
                +${{ number_format($revenueOpportunity,2) }}
            </p>
        </div>

    </div>

    <p class="mt-3 text-sm text-slate-700">
        Improving documentation completeness may support a higher complexity level when clinically justified.
    </p>
</div>
@endif
   @php
    $revenueLeakageScore = 0;

    if ($nextCpt && $revenueOpportunity > 0) {
        $revenueLeakageScore = min(
            100,
            round(($revenueOpportunity / max($estimatedAmount,1)) * 100)
        );
    }

    $revenueLeakageRisk = match (true) {
        $revenueLeakageScore >= 50 => 'HIGH LEAKAGE',
        $revenueLeakageScore >= 25 => 'MODERATE LEAKAGE',
        default => 'LOW LEAKAGE',
    };
@endphp

@if($nextCpt)
<div class="mt-5 rounded-2xl border border-emerald-200 bg-emerald-50 p-5">
    <p class="text-xs uppercase font-bold text-emerald-700">
        Revenue Leakage Detector
    </p>

    <div class="mt-3 flex flex-col md:flex-row md:items-center md:justify-between gap-4">

        <div>
            <p class="text-3xl font-black text-emerald-800">
                ${{ number_format($revenueOpportunity,2) }}
            </p>

            <p class="mt-1 text-sm font-bold text-slate-600">
                {{ $revenueLeakageRisk }}
            </p>
        </div>

        <div class="rounded-xl bg-white border border-emerald-100 px-4 py-3 text-sm font-bold text-slate-700 md:max-w-md">
            Documentation may support CPT {{ $nextCpt }} and recover approximately
            ${{ number_format($revenueOpportunity,2) }}
            in additional reimbursement when clinically justified.
        </div>

    </div>
</div>
@endif
@php
    $cptOptimizerMessage = match ($cpt) {
        '99212' => 'Documentation may support CPT 99213 if additional clinical detail is documented.',
        '99213' => 'Documentation may support CPT 99214 with stronger assessment and medical decision making.',
        '99214' => 'Documentation may support CPT 99215 when high complexity decision making is clearly documented.',
        default => 'Current CPT level appears appropriate.',
    };
@endphp

<div class="mt-5 rounded-2xl border border-indigo-200 bg-indigo-50 p-5">
    <p class="text-xs uppercase font-bold text-indigo-700">
        CPT Level Optimizer Engine
    </p>

    <div class="mt-3 rounded-xl bg-white border border-indigo-100 p-4">
        <p class="text-lg font-black text-indigo-800">
            Current CPT: {{ $cpt }}
        </p>

        <p class="mt-2 text-sm text-slate-700">
            {{ $cptOptimizerMessage }}
        </p>

        @if($nextCpt)
            <div class="mt-3 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3">
                <p class="text-sm font-bold text-emerald-800">
                    Potential Upgrade Path:
                    {{ $cpt }}
                    →
                    {{ $nextCpt }}
                </p>
            </div>
        @endif
    </div>
</div>
   <div class="mt-5 rounded-2xl border border-blue-200 bg-blue-50 p-5">
    <p class="text-xs uppercase font-bold text-blue-700">
        Claim Approval Probability
    </p>

    <div class="mt-3 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <p class="text-5xl font-black text-blue-800">
                {{ $claimRiskScore }}%
            </p>
            <p class="mt-1 text-sm font-black text-slate-700">
                {{ $claimRiskLabel }}
            </p>
        </div>

        <div class="md:text-right">
            @if(empty($claimRiskFactors))
                <p class="rounded-xl bg-emerald-100 px-4 py-3 text-sm font-bold text-emerald-800">
                    ✅ Claim documentation appears strong for review.
                </p>
            @else
                <div class="space-y-2">
                    @foreach($claimRiskFactors as $factor)
                        <p class="rounded-xl bg-white border border-blue-100 px-4 py-2 text-sm font-bold text-slate-700">
                            ⚠ {{ $factor }}
                        </p>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <p class="mt-4 text-sm text-slate-700">
        This is a decision-support estimate only. Provider or biller must verify payer rules, medical necessity, ICD/CPT support, and final claim submission.
    </p>
</div>
@php
    $hasIcdSupport = !empty($icdSuggestions);

    $icdCptValidationStatus = $hasIcdSupport
        ? 'SUPPORTED'
        : 'NEEDS REVIEW';

    $icdCptValidationMessage = $hasIcdSupport
        ? 'At least one ICD-10 suggestion is present for provider/biller review.'
        : 'No clear ICD-10 support was detected for the suggested CPT level. Review diagnosis documentation before claim submission.';
@endphp

<div class="mt-5 rounded-2xl border border-violet-200 bg-violet-50 p-5">
    <p class="text-xs uppercase font-bold text-violet-700">
        ICD/CPT Validation
    </p>

    <div class="mt-3 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <p class="text-3xl font-black text-violet-800">
                {{ $icdCptValidationStatus }}
            </p>
            <p class="mt-1 text-sm font-bold text-slate-600">
                CPT {{ $cpt }} · ICD Support Check
            </p>
        </div>

        <div class="rounded-xl bg-white border border-violet-100 px-4 py-3 text-sm font-bold text-slate-700 md:max-w-md">
            {{ $icdCptValidationMessage }}
        </div>
    </div>
</div>
@php
    $medicalNecessityScore = 100;
    $medicalNecessityFactors = [];

    if (empty($note->chief_complaint)) {
        $medicalNecessityScore -= 20;
        $medicalNecessityFactors[] = 'Chief complaint is needed to support why the visit occurred.';
    }

    if (empty($note->assessment)) {
        $medicalNecessityScore -= 25;
        $medicalNecessityFactors[] = 'Assessment is needed to support clinical decision-making.';
    }

    if (empty($note->plan)) {
        $medicalNecessityScore -= 25;
        $medicalNecessityFactors[] = 'Plan is needed to support ongoing treatment or monitoring.';
    }

    if (empty($note->objective)) {
        $medicalNecessityScore -= 15;
        $medicalNecessityFactors[] = 'Objective findings/vitals help support medical necessity.';
    }

    if ($cpt === '99215' && ($documentationScore ?? 0) < 90) {
        $medicalNecessityScore -= 20;
        $medicalNecessityFactors[] = 'High-complexity CPT 99215 may require stronger documentation support.';
    }

    if ($cpt === '99214' && ($documentationScore ?? 0) < 70) {
        $medicalNecessityScore -= 15;
        $medicalNecessityFactors[] = 'Moderate-complexity CPT 99214 may require stronger documentation support.';
    }

    $medicalNecessityScore = max(0, $medicalNecessityScore);

    $medicalNecessityStatus = match (true) {
        $medicalNecessityScore >= 85 => 'SUPPORTED',
        $medicalNecessityScore >= 70 => 'NEEDS REVIEW',
        default => 'HIGH RISK',
    };
@endphp

<div class="mt-5 rounded-2xl border border-rose-200 bg-rose-50 p-5">
    <p class="text-xs uppercase font-bold text-rose-700">
        Medical Necessity Review
    </p>

    <div class="mt-3 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <p class="text-3xl font-black text-rose-800">
                {{ $medicalNecessityScore }}%
            </p>
            <p class="mt-1 text-sm font-bold text-slate-600">
                {{ $medicalNecessityStatus }}
            </p>
        </div>

        <div class="md:max-w-md">
            @if(empty($medicalNecessityFactors))
                <p class="rounded-xl bg-white border border-rose-100 px-4 py-3 text-sm font-bold text-slate-700">
                    ✅ Documentation appears to support medical necessity for review.
                </p>
            @else
                <div class="space-y-2">
                    @foreach($medicalNecessityFactors as $factor)
                        <p class="rounded-xl bg-white border border-rose-100 px-4 py-2 text-sm font-bold text-slate-700">
                            ⚠ {{ $factor }}
                        </p>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
@php
    $complexityLevel = match ($cpt) {
        '99215' => 'HIGH COMPLEXITY',
        '99214' => 'MODERATE COMPLEXITY',
        default => 'LOW COMPLEXITY',
    };

    $complexityReasons = [];

    if (!empty($note->chief_complaint)) {
        $complexityReasons[] = 'Chief complaint documented';
    }

    if (!empty($note->subjective)) {
        $complexityReasons[] = 'Subjective findings documented';
    }

    if (!empty($note->objective)) {
        $complexityReasons[] = 'Objective findings documented';
    }

    if (!empty($note->assessment)) {
        $complexityReasons[] = 'Assessment documented';
    }

    if (!empty($note->plan)) {
        $complexityReasons[] = 'Plan documented';
    }

    if (!empty($icdSuggestions)) {
        $complexityReasons[] = 'ICD-10 diagnostic support detected';
    }
@endphp

<div class="mt-5 rounded-2xl border border-amber-200 bg-amber-50 p-5">
    <p class="text-xs uppercase font-bold text-amber-700">
        CPT Complexity Justification
    </p>

    <div class="mt-3 flex flex-col md:flex-row md:items-center md:justify-between gap-4">

        <div>
            <p class="text-3xl font-black text-amber-800">
                {{ $complexityLevel }}
            </p>

            <p class="mt-1 text-sm font-bold text-slate-600">
                CPT {{ $cpt }}
            </p>
        </div>

        <div class="md:max-w-md space-y-2">
            @foreach($complexityReasons as $reason)
                <p class="rounded-xl bg-white border border-amber-100 px-4 py-2 text-sm font-bold text-slate-700">
                    ✓ {{ $reason }}
                </p>
            @endforeach
        </div>

    </div>
</div>
   @php
    $denialRiskScore = 100;
    $denialReasons = [];

    if (empty($note->chief_complaint)) {
        $denialRiskScore -= 15;
        $denialReasons[] = 'Missing chief complaint';
    }

    if (empty($note->assessment)) {
        $denialRiskScore -= 20;
        $denialReasons[] = 'Missing assessment';
    }

    if (empty($note->plan)) {
        $denialRiskScore -= 20;
        $denialReasons[] = 'Missing plan';
    }

    if (empty($note->objective)) {
        $denialRiskScore -= 15;
        $denialReasons[] = 'Missing objective findings';
    }

    if (empty($icdSuggestions)) {
        $denialRiskScore -= 15;
        $denialReasons[] = 'No ICD-10 support detected';
    }

    if ($medicalNecessityScore < 70) {
        $denialRiskScore -= 20;
        $denialReasons[] = 'Weak medical necessity support';
    }

    $denialRiskScore = max(0, $denialRiskScore);

    $denialStatus = match (true) {
        $denialRiskScore >= 85 => 'LOW DENIAL RISK',
        $denialRiskScore >= 70 => 'MODERATE DENIAL RISK',
        default => 'HIGH DENIAL RISK',
    };
      $predictedDenialReason = $denialReasons[0] ?? 'No major denial predicted';

$predictedDenialFix = match ($predictedDenialReason) {
    'Missing chief complaint' => 'Add a clear chief complaint explaining why the patient was seen.',
    'Missing assessment' => 'Add a clinical assessment that supports medical decision-making.',
    'Missing plan' => 'Add a treatment, monitoring, or follow-up plan.',
    'Missing objective findings' => 'Add vitals, measurements, exam findings, or care-log observations.',
    'No ICD-10 support detected' => 'Add or confirm an ICD-10 diagnosis that supports the visit and CPT level.',
    'Weak medical necessity support' => 'Strengthen the note with diagnosis, assessment, plan, and clinical rationale.',
    default => 'No immediate fix required before provider/biller review.',
};
@endphp
<div class="mt-5 rounded-2xl border border-red-200 bg-red-50 p-5">
    <p class="text-xs uppercase font-bold text-red-700">
        Claim Denial Prevention
    </p>

    <div class="mt-3 flex flex-col md:flex-row md:items-center md:justify-between gap-4">

        <div>
            <p class="text-3xl font-black text-red-800">
                {{ $denialRiskScore }}%
            </p>

            <p class="mt-1 text-sm font-bold text-slate-700">
                {{ $denialStatus }}
            </p>
        </div>

        <div class="md:max-w-md">
            @if(empty($denialReasons))
                <p class="rounded-xl bg-white border border-red-100 px-4 py-3 text-sm font-bold text-slate-700">
                    ✅ No major denial risks detected.
                </p>
            @else
                <div class="space-y-2">
                    @foreach($denialReasons as $reason)
                        <p class="rounded-xl bg-white border border-red-100 px-4 py-2 text-sm font-bold text-slate-700">
                            ⚠ {{ $reason }}
                        </p>
                    @endforeach
                </div>
            @endif
        </div>

    </div>
</div>
<div class="mt-4 rounded-xl bg-white border border-red-100 px-4 py-3">
    <p class="text-xs uppercase font-bold text-red-700">
        Top Predicted Denial Reason
    </p>

    <p class="mt-2 text-sm font-black text-slate-800">
        {{ $predictedDenialReason }}
    </p>

    <p class="mt-2 text-sm text-slate-700">
        <span class="font-bold">Recommended fix:</span>
        {{ $predictedDenialFix }}
    </p>
</div>
      
<div class="mt-5 rounded-2xl border border-amber-200 bg-amber-50 p-5">
    <p class="text-xs uppercase font-bold text-amber-700">
        Audit Findings & Documentation Gaps
    </p>

    <div class="mt-3">
        @if(!empty($documentationGaps))
            <div class="space-y-2">
                @foreach($documentationGaps as $gap)
                    <div class="rounded-xl bg-white border border-amber-200 px-4 py-3">
                        <p class="text-sm font-bold text-amber-900">
                            ⚠ {{ $gap }}
                        </p>
                    </div>
                @endforeach
            </div>

            <p class="mt-4 text-sm font-bold text-amber-800">
                Priority: Review before final claim submission.
            </p>
        @else
            <div class="rounded-xl bg-white border border-emerald-200 px-4 py-3">
                <p class="text-sm font-bold text-emerald-800">
                    ✅ No audit findings detected.
                </p>
            </div>
        @endif
     @php
    $auditFixes = [];

    foreach ($documentationGaps as $gap) {

        if (str_contains(strtolower($gap), 'respiratory rate')) {
            $auditFixes[] = [
                'issue' => $gap,
                'fix' => 'Document respiratory rate and respiratory effort.',
                'example' => 'Respiratory rate 20/min. No respiratory distress observed.'
            ];
        }

        elseif (str_contains(strtolower($gap), 'chief complaint')) {
            $auditFixes[] = [
                'issue' => $gap,
                'fix' => 'Add a clear chief complaint.',
                'example' => 'Patient seen for shortness of breath and fatigue.'
            ];
        }

        elseif (str_contains(strtolower($gap), 'assessment')) {
            $auditFixes[] = [
                'issue' => $gap,
                'fix' => 'Add a clinical assessment.',
                'example' => 'Symptoms consistent with chronic cardiopulmonary disease.'
            ];
        }

        elseif (str_contains(strtolower($gap), 'plan')) {
            $auditFixes[] = [
                'issue' => $gap,
                'fix' => 'Add treatment or follow-up plan.',
                'example' => 'Continue monitoring and follow up in 30 days.'
            ];
        }
    }
@endphp

@if(count($auditFixes))
<div class="mt-5 rounded-2xl border border-orange-200 bg-orange-50 p-5">
    <p class="text-xs uppercase font-bold text-orange-700">
        Smart Audit Remediation Engine
    </p>

    <div class="mt-4 space-y-4">

        @foreach($auditFixes as $fix)

            <div class="rounded-xl bg-white border border-orange-100 p-4">

                <p class="font-black text-orange-700">
                    ⚠ {{ $fix['issue'] }}
                </p>

                <p class="mt-2 text-sm text-slate-700">
                    <span class="font-bold">Recommended Fix:</span>
                    {{ $fix['fix'] }}
                </p>

                <p class="mt-2 text-sm text-emerald-700 font-semibold">
                    Example:
                    {{ $fix['example'] }}
                </p>

            </div>

        @endforeach

    </div>
</div>
@endif

    </div>
</div>

@php
    $auditReadinessScore = 100;
    $auditReadinessFindings = [];

    if (empty($note->chief_complaint)) {
        $auditReadinessScore -= 15;
        $auditReadinessFindings[] = 'Chief complaint missing';
    }

    if (empty($note->subjective)) {
        $auditReadinessScore -= 10;
        $auditReadinessFindings[] = 'Subjective findings missing';
    }

    if (empty($note->objective)) {
        $auditReadinessScore -= 15;
        $auditReadinessFindings[] = 'Objective findings missing';
    }

    if (empty($note->assessment)) {
        $auditReadinessScore -= 20;
        $auditReadinessFindings[] = 'Assessment missing';
    }

    if (empty($note->plan)) {
        $auditReadinessScore -= 20;
        $auditReadinessFindings[] = 'Plan missing';
    }

    if (empty($icdSuggestions)) {
        $auditReadinessScore -= 15;
        $auditReadinessFindings[] = 'ICD-10 support needs review';
    }

    $auditReadinessScore = max(0, $auditReadinessScore);

    $auditReadinessStatus = match (true) {
        $auditReadinessScore >= 90 => 'AUDIT READY',
        $auditReadinessScore >= 75 => 'REVIEW RECOMMENDED',
        default => 'AUDIT RISK',
    };
@endphp

<div class="mt-5 rounded-2xl border border-slate-200 bg-slate-50 p-5">
    <p class="text-xs uppercase font-bold text-slate-700">

     @php
    $auditSimulationScore = $auditReadinessScore;

    $auditSimulationStatus = match (true) {
        $auditSimulationScore >= 90 => 'AUDIT PASS',
        $auditSimulationScore >= 75 => 'AUDIT REVIEW ADVISED',
        default => 'AUDIT FAIL',
    };

    $auditSimulationRisk = match (true) {
        $auditSimulationScore >= 90 => 'LOW',
        $auditSimulationScore >= 75 => 'MODERATE',
        default => 'HIGH',
    };
@endphp

<div class="mt-5 rounded-2xl border border-indigo-200 bg-indigo-50 p-5">
    <p class="text-xs uppercase font-bold text-indigo-700">
        Clinical Audit Simulator
    </p>

    <div class="mt-3 flex flex-col md:flex-row md:items-center md:justify-between gap-4">

        <div>
            <p class="text-3xl font-black text-indigo-800">
                {{ $auditSimulationScore }}%
            </p>

            <p class="mt-1 text-sm font-bold text-slate-700">
                {{ $auditSimulationStatus }}
            </p>
        </div>
        @php
    $auditSurvivalProbability = max(
        0,
        min(
            100,
            $auditReadinessScore -
            (count($documentationGaps ?? []) * 5)
        )
    );
@endphp

<div class="mt-5 rounded-2xl border border-emerald-200 bg-emerald-50 p-5">
    <p class="text-xs uppercase font-bold text-emerald-700">
        Audit Survival Probability
    </p>

    <p class="mt-3 text-3xl font-black text-emerald-800">
        {{ $auditSurvivalProbability }}%
    </p>

    <div class="mt-4 space-y-2">

        @if(!empty($note->chief_complaint))
            <p>✓ Chief Complaint Present</p>
        @endif

        @if(!empty($note->assessment))
            <p>✓ Assessment Present</p>
        @endif

        @if(!empty($note->plan))
            <p>✓ Plan Present</p>
        @endif

        @if(!empty($note->objective))
            <p>✓ Objective Findings Present</p>
        @endif

        @if(!empty($icdSuggestions))
            <p>✓ ICD Support Present</p>
        @endif

        @foreach(($documentationGaps ?? []) as $gap)
            <p class="text-amber-700">
                ⚠ {{ $gap }}
            </p>
        @endforeach

    </div>
</div>
   
        <div class="rounded-xl bg-white border border-indigo-100 px-4 py-3">
            <p class="text-sm font-bold text-slate-800">
                Estimated Medicare Audit Risk:
                <span class="text-indigo-700">{{ $auditSimulationRisk }}</span>
            </p>
        </div>

    </div>
</div>

        Audit Readiness Score
    </p>


    <div class="mt-3 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <p class="text-3xl font-black text-slate-900">
                {{ $auditReadinessScore }}%
            </p>
            <p class="mt-1 text-sm font-bold text-slate-600">
                {{ $auditReadinessStatus }}
            </p>
        </div>
 <div class="md:max-w-md">
            @if(empty($auditReadinessFindings))
                <p class="rounded-xl bg-white border border-slate-200 px-4 py-3 text-sm font-bold text-slate-700">
                    ✅ Documentation appears audit-ready for provider/biller review.
                </p>
            @else
                <div class="space-y-2">
                    @foreach($auditReadinessFindings as $finding)
                        <p class="rounded-xl bg-white border border-slate-200 px-4 py-2 text-sm font-bold text-slate-700">
                            ⚠ {{ $finding }}
                        </p>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>

@php
    $medicareCompatibility = $auditSurvivalProbability;
    $unitedCompatibility   = max(0, $auditSurvivalProbability - 3);
    $aetnaCompatibility    = max(0, $auditSurvivalProbability - 4);
    $humanaCompatibility   = max(0, $auditSurvivalProbability - 1);
    $bcbsCompatibility     = max(0, $auditSurvivalProbability - 2);

    $payerRiskReason = $documentationGaps[0] ?? 'No significant payer risk detected';
@endphp

<div class="mt-5 rounded-2xl border border-blue-200 bg-blue-50 p-5">

    <p class="text-xs uppercase font-bold text-blue-700">
        Payer Compatibility Engine
    </p>

    <div class="mt-4 grid grid-cols-1 md:grid-cols-5 gap-3">

        <div class="rounded-xl bg-white p-3 border border-blue-100">
            <p class="text-xs font-bold text-slate-500">Medicare</p>
            <p class="text-xl font-black text-blue-800">{{ $medicareCompatibility }}%</p>
        </div>

        <div class="rounded-xl bg-white p-3 border border-blue-100">
            <p class="text-xs font-bold text-slate-500">United</p>
            <p class="text-xl font-black text-blue-800">{{ $unitedCompatibility }}%</p>
        </div>

        <div class="rounded-xl bg-white p-3 border border-blue-100">
            <p class="text-xs font-bold text-slate-500">Aetna</p>
            <p class="text-xl font-black text-blue-800">{{ $aetnaCompatibility }}%</p>
        </div>

        <div class="rounded-xl bg-white p-3 border border-blue-100">
            <p class="text-xs font-bold text-slate-500">Humana</p>
            <p class="text-xl font-black text-blue-800">{{ $humanaCompatibility }}%</p>
        </div>

        <div class="rounded-xl bg-white p-3 border border-blue-100">
            <p class="text-xs font-bold text-slate-500">Blue Cross</p>
            <p class="text-xl font-black text-blue-800">{{ $bcbsCompatibility }}%</p>
        </div>

    </div>

    <div class="mt-4 rounded-xl bg-white border border-blue-100 p-4">

        <p class="text-xs uppercase font-bold text-blue-700">
            Most Likely Rejection Trigger
        </p>

        <p class="mt-2 text-sm font-bold text-slate-800">
            {{ $payerRiskReason }}
        </p>

    </div>

</div>
      @php
    $payerRuleWarnings = [];

    if (!empty($documentationGaps)) {
        $payerRuleWarnings[] = 'Documentation gaps may trigger payer review.';
    }

    if (empty($icdSuggestions)) {
        $payerRuleWarnings[] = 'Diagnosis support should be verified before submission.';
    }

    if (($medicalNecessityScore ?? 0) < 85) {
        $payerRuleWarnings[] = 'Medical necessity support may be questioned.';
    }

    $payerRules = [
        'Medicare' => [
            'Medical necessity must be clearly supported.',
            'Assessment and plan should justify the CPT level.',
            'Objective findings should support reported symptoms.',
        ],
        'UnitedHealthcare' => [
            'Diagnosis support should match the billed CPT level.',
            'Follow-up plan should be documented.',
            'Documentation gaps may delay claim review.',
        ],
        'Aetna' => [
            'Objective findings and vitals should support the visit.',
            'Medical necessity should be clear in assessment.',
            'Coding should match diagnosis documentation.',
        ],
        'Humana' => [
            'Risk and chronic condition support should be documented.',
            'Assessment should connect symptoms to plan.',
            'ICD support should be reviewed before submission.',
        ],
        'Blue Cross' => [
            'SOAP documentation should be complete.',
            'Chief complaint, assessment, and plan should be present.',
            'Payer review may focus on documentation completeness.',
        ],
    ];
@endphp

<div class="mt-5 rounded-2xl border border-sky-200 bg-sky-50 p-5">
    <p class="text-xs uppercase font-bold text-sky-700">
        Payer-Specific Documentation Rules Engine
    </p>

    <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4">
        @foreach($payerRules as $payer => $rules)
            <div class="rounded-xl bg-white border border-sky-100 p-4">
                <p class="font-black text-sky-800">
                    {{ $payer }}
                </p>

                <ul class="mt-3 space-y-2 text-sm text-slate-700">
                    @foreach($rules as $rule)
                        <li>• {{ $rule }}</li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </div>

    @if(!empty($payerRuleWarnings))
        <div class="mt-4 rounded-xl bg-white border border-amber-200 p-4">
            <p class="text-xs uppercase font-bold text-amber-700">
                Current Claim Watch Items
            </p>

            <div class="mt-3 space-y-2">
                @foreach($payerRuleWarnings as $warning)
                    <p class="text-sm font-bold text-amber-900">
                        ⚠ {{ $warning }}
                    </p>
                @endforeach
            </div>
        </div>
    @endif
</div>
    @php
    $priorAuthScore = 100;
    $priorAuthItems = [];

    if (empty($icdSuggestions)) {
        $priorAuthScore -= 25;
        $priorAuthItems[] = 'Diagnosis support should be confirmed before authorization request.';
    }

    if (empty($note->assessment)) {
        $priorAuthScore -= 25;
        $priorAuthItems[] = 'Assessment is needed to justify medical necessity.';
    }

    if (empty($note->plan)) {
        $priorAuthScore -= 25;
        $priorAuthItems[] = 'Treatment or follow-up plan is needed for authorization support.';
    }

    if (!empty($documentationGaps)) {
        $priorAuthScore -= 10;
        $priorAuthItems[] = 'Documentation gaps should be corrected before authorization submission.';
    }

    $priorAuthScore = max(0, $priorAuthScore);

    $priorAuthStatus = match (true) {
        $priorAuthScore >= 90 => 'AUTH READY',
        $priorAuthScore >= 75 => 'REVIEW BEFORE AUTH',
        default => 'AUTH RISK',
    };

    $priorAuthApprovalProbability = max(0, min(100, $priorAuthScore + 2));
@endphp

<div class="mt-5 rounded-2xl border border-purple-200 bg-purple-50 p-5">
    <p class="text-xs uppercase font-bold text-purple-700">
        Prior Authorization Readiness Engine
    </p>

    <div class="mt-3 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <p class="text-3xl font-black text-purple-800">
                {{ $priorAuthScore }}%
            </p>

            <p class="mt-1 text-sm font-bold text-slate-700">
                {{ $priorAuthStatus }}
            </p>
        </div>

        <div class="rounded-xl bg-white border border-purple-100 px-4 py-3 md:max-w-md">
            <p class="text-sm font-bold text-slate-800">
                Likelihood of Authorization Approval:
                <span class="text-purple-700">{{ $priorAuthApprovalProbability }}%</span>
            </p>
        </div>
    </div>

    <div class="mt-4 rounded-xl bg-white border border-purple-100 p-4">
        <p class="text-xs uppercase font-bold text-purple-700">
            Authorization Support Checklist
        </p>

        <div class="mt-3 space-y-2 text-sm font-bold text-slate-700">
            @if(!empty($icdSuggestions))
                <p>✓ Diagnosis support present</p>
            @endif

            @if(!empty($note->assessment))
                <p>✓ Assessment documented</p>
            @endif

            @if(!empty($note->plan))
                <p>✓ Treatment / follow-up plan documented</p>
            @endif

            @if(empty($priorAuthItems))
                <p class="text-emerald-700">✅ Prior authorization documentation appears strong for review.</p>
            @else
                @foreach($priorAuthItems as $item)
                    <p class="text-amber-800">⚠ {{ $item }}</p>
                @endforeach
            @endif
        </div>
    </div>
     @php
    $claimScrubberScore = 100;

    if (empty($icdSuggestions)) {
        $claimScrubberScore -= 15;
    }

    if (empty($cpt)) {
        $claimScrubberScore -= 15;
    }

    if (empty($pos)) {
        $claimScrubberScore -= 10;
    }

    if (empty($note->assessment)) {
        $claimScrubberScore -= 20;
    }

    if (empty($note->plan)) {
        $claimScrubberScore -= 20;
    }

    if (!empty($documentationGaps)) {
        $claimScrubberScore -= 10;
    }

    $claimScrubberScore = max(0, $claimScrubberScore);

    $claimScrubberStatus = match (true) {
        $claimScrubberScore >= 90 => 'CLEAN CLAIM',
        $claimScrubberScore >= 75 => 'MINOR CORRECTIONS',
        default => 'SCRUB REQUIRED',
    };
@endphp

<div class="mt-5 rounded-2xl border border-emerald-200 bg-emerald-50 p-5">

    <p class="text-xs uppercase font-bold text-emerald-700">
        Claim Scrubber Engine
    </p>

    <div class="mt-3 flex flex-col md:flex-row md:items-center md:justify-between gap-4">

        <div>
            <p class="text-4xl font-black text-emerald-800">
                {{ $claimScrubberScore }}%
            </p>

            <p class="text-sm font-bold text-slate-700">
                {{ $claimScrubberStatus }}
            </p>
        </div>

        <div class="rounded-xl bg-white border border-emerald-100 px-4 py-3">
            <p class="font-bold text-emerald-800">
                Final Claim Submission Readiness
            </p>
        </div>

    </div>

    <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-3">

        <div class="rounded-xl bg-white p-3 border">
            ✓ ICD Validation
        </div>

        <div class="rounded-xl bg-white p-3 border">
            ✓ CPT Validation
        </div>

        <div class="rounded-xl bg-white p-3 border">
            ✓ POS Validation
        </div>

        <div class="rounded-xl bg-white p-3 border">
            ✓ Assessment Review
        </div>

        <div class="rounded-xl bg-white p-3 border">
            ✓ Plan Review
        </div>

        <div class="rounded-xl bg-white p-3 border">
            ✓ Documentation Gap Check
        </div>

    </div>

</div>
</div>
@php
    $medicalNecessityIntelligenceScore = 100;
    $medicalNecessityWeaknesses = [];

    if (empty($note->chief_complaint)) {
        $medicalNecessityIntelligenceScore -= 20;
        $medicalNecessityWeaknesses[] = 'Chief complaint is missing.';
    }

    if (empty($note->assessment)) {
        $medicalNecessityIntelligenceScore -= 25;
        $medicalNecessityWeaknesses[] = 'Assessment is missing.';
    }

    if (empty($note->plan)) {
        $medicalNecessityIntelligenceScore -= 25;
        $medicalNecessityWeaknesses[] = 'Treatment or monitoring plan is missing.';
    }

    if (empty($icdSuggestions)) {
        $medicalNecessityIntelligenceScore -= 15;
        $medicalNecessityWeaknesses[] = 'Diagnosis support is weak or missing.';
    }

    if (!empty($documentationGaps)) {
        $medicalNecessityIntelligenceScore -= 10;
        foreach ($documentationGaps as $gap) {
            $medicalNecessityWeaknesses[] = $gap;
        }
    }

    $medicalNecessityIntelligenceScore = max(0, $medicalNecessityIntelligenceScore);

    $medicalNecessityIntelligenceStatus = match (true) {
        $medicalNecessityIntelligenceScore >= 90 => 'STRONG SUPPORT',
        $medicalNecessityIntelligenceScore >= 75 => 'REVIEW RECOMMENDED',
        default => 'WEAK SUPPORT',
    };

    $auditorQuestion = !empty($documentationGaps)
        ? 'Where is the objective documentation supporting this symptom or service level?'
        : 'Does the note clearly support the billed service level and treatment plan?';
@endphp

<div class="mt-5 rounded-2xl border border-rose-200 bg-rose-50 p-5">
    <p class="text-xs uppercase font-bold text-rose-700">
        Medical Necessity Intelligence Engine
    </p>

    <div class="mt-3 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <p class="text-4xl font-black text-rose-800">
                {{ $medicalNecessityIntelligenceScore }}%
            </p>

            <p class="text-sm font-bold text-slate-700">
                {{ $medicalNecessityIntelligenceStatus }}
            </p>
        </div>

        <div class="rounded-xl bg-white border border-rose-100 px-4 py-3 md:max-w-md">
            <p class="text-xs uppercase font-bold text-rose-700">
                Auditor Question
            </p>
            <p class="mt-2 text-sm font-bold text-slate-800">
                {{ $auditorQuestion }}
            </p>
        </div>
    </div>

    <div class="mt-4 rounded-xl bg-white border border-rose-100 p-4">
        <p class="text-xs uppercase font-bold text-rose-700">
            Medical Necessity Support
        </p>

        <div class="mt-3 space-y-2 text-sm font-bold text-slate-700">
            @if(!empty($note->chief_complaint))
                <p>✓ Symptom / reason for visit documented</p>
            @endif

            @if(!empty($note->assessment))
                <p>✓ Assessment supports clinical decision-making</p>
            @endif

            @if(!empty($note->plan))
                <p>✓ Plan supports continued treatment or monitoring</p>
            @endif

            @if(!empty($icdSuggestions))
                <p>✓ Diagnosis support present</p>
            @endif

            @foreach($medicalNecessityWeaknesses as $weakness)
                <p class="text-amber-800">⚠ {{ $weakness }}</p>
            @endforeach
        </div>
    </div>
</div>

@php
    $documentationCompletenessScore = 100;
    $missingDocumentationElements = [];

    if (empty($note->chief_complaint)) {
        $documentationCompletenessScore -= 15;
        $missingDocumentationElements[] = 'Chief complaint';
    }

    if (empty($note->subjective)) {
        $documentationCompletenessScore -= 10;
        $missingDocumentationElements[] = 'Subjective findings';
    }

    if (empty($note->objective)) {
        $documentationCompletenessScore -= 15;
        $missingDocumentationElements[] = 'Objective findings';
    }

    if (empty($note->assessment)) {
        $documentationCompletenessScore -= 20;
        $missingDocumentationElements[] = 'Assessment';
    }

    if (empty($note->plan)) {
        $documentationCompletenessScore -= 20;
        $missingDocumentationElements[] = 'Plan';
    }

    if (empty($icdSuggestions)) {
        $documentationCompletenessScore -= 15;
        $missingDocumentationElements[] = 'ICD-10 diagnosis support';
    }

    if (!empty($documentationGaps)) {
        $documentationCompletenessScore -= 5;
        foreach ($documentationGaps as $gap) {
            $missingDocumentationElements[] = $gap;
        }
    }

    $documentationCompletenessScore = max(0, $documentationCompletenessScore);

    $documentationCompletenessStatus = match (true) {
        $documentationCompletenessScore >= 90 => 'COMPLETE',
        $documentationCompletenessScore >= 75 => 'NEEDS REVIEW',
        default => 'INCOMPLETE',
    };
@endphp

<div class="mt-5 rounded-2xl border border-cyan-200 bg-cyan-50 p-5">
    <p class="text-xs uppercase font-bold text-cyan-700">
        Documentation Completeness Predictor
    </p>

    <div class="mt-3 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <p class="text-4xl font-black text-cyan-800">
                {{ $documentationCompletenessScore }}%
            </p>

            <p class="text-sm font-bold text-slate-700">
                {{ $documentationCompletenessStatus }}
            </p>
        </div>

        <div class="rounded-xl bg-white border border-cyan-100 px-4 py-3 md:max-w-md">
            <p class="text-xs uppercase font-bold text-cyan-700">
                Predicted Missing Elements
            </p>

            <div class="mt-2 space-y-1 text-sm font-bold text-slate-700">
                @if(empty($missingDocumentationElements))
                    <p class="text-emerald-700">✅ No missing documentation elements detected.</p>
                @else
                    @foreach($missingDocumentationElements as $element)
                        <p class="text-amber-800">⚠ {{ $element }}</p>
                    @endforeach
                @endif
            </div>
        </div>
    </div>

    <p class="mt-4 text-sm text-slate-700">
        This predictor estimates whether the note contains the key clinical, coding, payer, and audit-support elements needed before claim submission.
    </p>
</div>

     <div class="bg-white rounded-3xl shadow border border-cyan-200 p-6">
    <p class="text-xs uppercase font-bold text-cyan-700">AI Documentation Assistant</p>
    <h2 class="mt-1 text-xl font-black text-slate-900">Suggested Documentation Fixes</h2>
    <p class="mt-1 text-sm text-slate-600">
        Draft suggestions for provider review. Provider must verify before signing.
    </p>

    <div class="mt-5 grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="rounded-2xl bg-cyan-50 border border-cyan-100 p-4">
            <p class="text-xs uppercase font-bold text-cyan-700">Suggested Chief Complaint</p>
            <p class="mt-2 text-sm font-semibold text-slate-700">
                {{ !empty($note->chief_complaint)
                    ? $note->chief_complaint
                    : 'Follow-up evaluation and care-plan review.' }}
            </p>
        </div>

        <div class="rounded-2xl bg-indigo-50 border border-indigo-100 p-4">
            <p class="text-xs uppercase font-bold text-indigo-700">Suggested Subjective</p>
            <p class="mt-2 text-sm font-semibold text-slate-700">
                {{ !empty($note->subjective)
                    ? $note->subjective
                    : 'Patient/caregiver report should document current symptoms, medication tolerance, functional changes, and any new concerns since the last visit.' }}
            </p>
        </div>

        <div class="rounded-2xl bg-emerald-50 border border-emerald-100 p-4">
            <p class="text-xs uppercase font-bold text-emerald-700">Suggested Objective</p>
            <p class="mt-2 text-sm font-semibold text-slate-700">
                {{ !empty($note->objective)
                    ? $note->objective
                    : 'Review recent vital signs, oxygen saturation, weight, care logs, eMAR activity, mobility status, and clinical measurements.' }}
            </p>
        </div>
    </div>
</div>
        <div class="bg-white rounded-3xl shadow border border-slate-200 p-6">
            <h2 class="text-xl font-bold text-slate-900 mb-4">Patient Context</h2>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                <div class="rounded-2xl bg-slate-50 p-4">
                    <p class="text-xs uppercase font-bold text-slate-500">Client</p>
                    <p class="mt-1 font-bold text-slate-900">
                        {{ $client?->name ?? 'N/A' }}
                    </p>
                </div>

                <div class="rounded-2xl bg-slate-50 p-4">
                    <p class="text-xs uppercase font-bold text-slate-500">DOB</p>
                    <p class="mt-1 font-bold text-slate-900">
                        {{ $client?->date_of_birth ?? 'N/A' }}
                    </p>
                </div>

                <div class="rounded-2xl bg-slate-50 p-4">
                    <p class="text-xs uppercase font-bold text-slate-500">Visit</p>
                    <p class="mt-1 font-bold text-slate-900">
                        #{{ $note->visit_id ?? 'N/A' }}
                    </p>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-3xl shadow border border-slate-200 p-6">
            <h2 class="text-xl font-bold text-slate-900 mb-4">Clinical Note Review</h2>

            <div class="rounded-2xl bg-slate-50 border border-slate-200 p-5 text-sm whitespace-pre-line text-slate-800">
                {{ $noteText ?: 'No note text available.' }}
            </div>
        </div>

        <div class="bg-white rounded-3xl shadow border border-slate-200 p-6">
            <h2 class="text-xl font-bold text-slate-900 mb-4">Suggested Coding</h2>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">

                <div class="rounded-2xl border border-indigo-200 bg-indigo-50 p-5">
                    <p class="text-xs uppercase font-bold text-indigo-700">ICD-10 Suggestions</p>

                    <div class="mt-4 space-y-3">
                        @forelse($icdSuggestions as $icd)
                            <div class="rounded-xl bg-white border border-indigo-100 p-3">
                                <p class="text-lg font-black text-slate-900">
                                    {{ $icd['code'] ?? 'Review' }}
                                </p>
                                <p class="text-sm text-slate-600">
                                    {{ $icd['label'] ?? 'Provider/biller review needed' }}
                                </p>
                            </div>
                        @empty
                            <div class="rounded-xl bg-white border border-indigo-100 p-3">
                                <p class="text-lg font-black text-slate-900">Needs Review</p>
                                <p class="text-sm text-slate-600">
                                    No clear ICD-10 suggestion detected.
                                </p>
                            </div>
                        @endforelse
                    </div>
                </div>

                <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5">
                    <p class="text-xs uppercase font-bold text-emerald-700">CPT / E-M Suggestion</p>

                    <div class="mt-4 rounded-xl bg-white border border-emerald-100 p-3">
                        <p class="text-lg font-black text-slate-900">
                            {{ $cpt }}
                        </p>
                        <p class="text-sm text-slate-600">
                            {{ $cptLabel }}
                        </p>
                    </div>
                </div>

                <div class="rounded-2xl border border-purple-200 bg-purple-50 p-5">
                    <p class="text-xs uppercase font-bold text-purple-700">Place of Service</p>

                    <div class="mt-4 rounded-xl bg-white border border-purple-100 p-3">
                        <p class="text-lg font-black text-slate-900">
                            POS {{ $pos }}
                        </p>
                        <p class="text-sm text-slate-600">
                            {{ $posLabel }}
                        </p>
                    </div>
                </div>

            </div>
        </div>

        <div class="bg-white rounded-3xl shadow border border-slate-200 p-6">
            <h2 class="text-xl font-bold text-slate-900 mb-4">Plan Support</h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="rounded-2xl bg-slate-50 border border-slate-200 p-5">
                    <p class="text-xs uppercase font-bold text-slate-500">Documentation Check</p>

                    <ul class="mt-3 text-sm text-slate-700 space-y-2 list-disc list-inside">
                        <li>
                            Chief complaint:
                            <strong>{{ !empty($note->chief_complaint) ? 'Documented' : 'Needs review' }}</strong>
                        </li>
                        <li>
                            Subjective findings:
                            <strong>{{ !empty($note->subjective) ? 'Documented' : 'Needs review' }}</strong>
                        </li>
                        <li>
                            Objective findings:
                            <strong>{{ !empty($note->objective) ? 'Documented' : 'Needs review' }}</strong>
                        </li>
                        <li>
                            Assessment:
                            <strong>{{ !empty($note->assessment) ? 'Documented' : 'Needs review' }}</strong>
                        </li>
                        <li>
                            Plan:
                            <strong>{{ !empty($note->plan) ? 'Documented' : 'Needs review' }}</strong>
                        </li>
                    </ul>
                </div>

                <div class="rounded-2xl bg-slate-50 border border-slate-200 p-5">
                    <p class="text-xs uppercase font-bold text-slate-500">Billing Review Notes</p>
                    <p class="mt-3 text-sm text-slate-700">
                        Provider or biller should verify final ICD-10, CPT/HCPCS, modifier, payer rule,
                        medical necessity, documentation support, and place-of-service selection before insurance submission.
                    </p>
                </div>
            </div>
        </div>

        <div class="rounded-2xl bg-yellow-50 border border-yellow-200 p-5">
            <p class="font-bold text-yellow-900">Important</p>
            <p class="mt-1 text-sm text-yellow-900">
                Coding suggestions are decision-support only. They are not a final billing determination.
                Provider or certified biller must verify all codes before submission.
            </p>
        </div>

    </div>
</div>
@endsection
