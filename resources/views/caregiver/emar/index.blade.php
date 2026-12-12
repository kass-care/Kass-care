@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-slate-100 py-8">
    <div class="mx-auto max-w-7xl px-4">

        {{-- HERO --}}
        <div class="mb-8 rounded-[2rem] bg-slate-950 p-7 text-white shadow-2xl border border-emerald-500">
            <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <p class="text-xs uppercase tracking-[0.35em] text-emerald-300 font-black">
                        {{ __('KASSCARE eMAR') }}
                    </p>

                    <h1 class="mt-3 text-4xl font-black tracking-tight text-white">
                        {{ __('Medication Administration Record') }}
                    </h1>

                    <p class="mt-3 max-w-3xl text-base font-semibold text-slate-200">
                        {{ __('Digital medication pass workflow for caregivers — real-time signing, timestamps, refusal tracking, and audit-ready documentation.') }}
                    </p>

                    <div class="mt-5 flex flex-wrap gap-3">
                        <span class="rounded-full bg-emerald-600 px-4 py-2 text-sm font-black text-white">
                            📅 {{ \Carbon\Carbon::parse($today)->format('M d, Y') }}
                        </span>

                        <span class="rounded-full bg-cyan-600 px-4 py-2 text-sm font-black text-white">
                            👤 {{ auth()->user()->name ?? 'Caregiver' }}
                        </span>
                    </div>
                </div>

                <a href="{{ route('caregiver.dashboard') }}"
                   class="inline-flex items-center justify-center rounded-2xl bg-white px-5 py-3 text-sm font-black text-slate-950 shadow-lg hover:bg-emerald-50">
                    {{ __('← Back to Dashboard') }}
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="mb-6 rounded-2xl border border-emerald-300 bg-emerald-100 px-6 py-4 text-emerald-900 font-black shadow-sm">
                ✅ {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="kc-flash kc-flash--err" role="alert" style="margin-bottom:20px">⚠ {{ session('error') }}</div>
        @endif
        @if($errors->any())
            <div class="kc-flash kc-flash--err" role="alert" style="margin-bottom:20px">⚠ {{ $errors->first() }}</div>
        @endif

        @if($hasControlled)
            <a href="{{ route('caregiver.emar.count') }}" class="kc-card" style="display:flex;justify-content:space-between;align-items:center;gap:16px;padding:16px 20px;margin-bottom:20px;text-decoration:none;color:var(--kc-ink)">
                <span><b>🔒 {{ __('Controlled medicine count') }}</b><span class="kc-list-sub" style="display:block">{{ __('Count with a second person at every shift change.') }}</span></span>
                <span aria-hidden="true">→</span>
            </a>
        @endif

        @if($followUps->isNotEmpty())
            <div style="margin-bottom:24px;border:2px solid #e2b55a;background:#fff8e8;border-radius:20px;padding:18px">
                <p style="margin:0;font-weight:800;font-size:18px;color:#7a4d08">⏰ {{ __('Did the as-needed medicine work?') }}</p>
                <p style="margin:2px 0 0;color:#8a5a10">{{ __('Check on the resident and record the result.') }}</p>
                @foreach($followUps as $f)
                    <form method="POST" action="{{ route('caregiver.emar.prn-followup', $f->id) }}" style="margin-top:14px;background:#fff;border:1px solid #f0dca8;border-radius:16px;padding:14px">
                        @csrf
                        <p style="margin:0;font-weight:800;color:var(--kc-ink)">{{ $f->client?->name }} · {{ $f->medication?->medication_name }} {{ $f->medication?->dose }}</p>
                        <p class="kc-list-sub" style="margin:2px 0 0">
                            {{ __('Given') }} {{ $f->administered_at?->timezone(config('app.local_timezone'))->format('g:i A') }}{{ $f->prn_reason ? ' · ' . $f->prn_reason : '' }}
                            @if($f->prn_followup_due_at && $f->prn_followup_due_at->isFuture()) · {{ __('check at') }} {{ $f->prn_followup_due_at->timezone(config('app.local_timezone'))->format('g:i A') }}@endif
                        </p>
                        <div class="kc-choice" style="margin-top:10px">
                            @foreach(\App\Models\EmarAdministration::PRN_EFFECTS as $v => $l)
                                <input type="radio" id="pe-{{ $f->id }}-{{ $v }}" name="prn_effect" value="{{ $v }}" required>
                                <label for="pe-{{ $f->id }}-{{ $v }}">{{ __($l) }}</label>
                            @endforeach
                        </div>
                        <input type="text" name="prn_effect_note" maxlength="500" class="kc-input" style="margin-top:10px;width:100%" placeholder="{{ __('What did you see? (optional)') }}">
                        <button class="kc-btn kc-btn--primary" style="margin-top:10px">{{ __('Save follow-up') }}</button>
                    </form>
                @endforeach
            </div>
        @endif

        {{-- LEGEND --}}
        <div class="mb-8 grid grid-cols-1 gap-4 md:grid-cols-5">
            <div class="rounded-2xl bg-white p-5 shadow border border-emerald-200">
                <p class="text-xs font-black uppercase text-slate-500">{{ __('Given') }}</p>
                <p class="mt-1 text-xl font-black text-emerald-700">{{ __('✅ Signed') }}</p>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow border border-amber-200">
                <p class="text-xs font-black uppercase text-slate-500">{{ __('Refused') }}</p>
                <p class="mt-1 text-xl font-black text-amber-700">{{ __('⚠ Refused') }}</p>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow border border-orange-200">
                <p class="text-xs font-black uppercase text-slate-500">{{ __('Held') }}</p>
                <p class="mt-1 text-xl font-black text-orange-700">{{ __('⏸ Held') }}</p>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow border border-red-200">
                <p class="text-xs font-black uppercase text-slate-500">{{ __('Missed') }}</p>
                <p class="mt-1 text-xl font-black text-red-700">{{ __('🚫 Missed') }}</p>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow border border-slate-200">
                <p class="text-xs font-black uppercase text-slate-500">{{ __('Pending') }}</p>
                <p class="mt-1 text-xl font-black text-slate-700">{{ __('⏳ Pending') }}</p>
            </div>
        </div>

        {{-- CLIENTS --}}
        <div class="space-y-8">
            @forelse($clients as $client)
                <div class="overflow-hidden rounded-[2rem] border border-slate-200 bg-white shadow-xl">

                    {{-- PATIENT HEADER --}}
                    <div class="bg-slate-900 px-6 py-5 text-white">
                        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                            <div style="display:flex;gap:16px;align-items:center">
                            <img src="{{ $client->photo_url }}" alt="Photo of {{ $client->name ?? 'patient' }}" style="width:72px;height:72px;border-radius:16px;object-fit:cover;border:3px solid rgba(255,255,255,.25);flex:none">
                            <div>
                                <p class="text-xs font-black uppercase tracking-[0.25em] text-emerald-300">
                                    {{ __('Patient Medication Pass') }}
                                </p>

                                <h2 class="mt-2 text-2xl font-black text-white">
                                    {{ $client->name ?? trim(($client->first_name ?? '') . ' ' . ($client->last_name ?? '')) ?: 'Unnamed Client' }}
                                </h2>

                                <p class="mt-1 text-sm font-semibold text-slate-300">
                                    {{ __('Room:') }} {{ $client->room ?? 'N/A' }}
                                    @if(!empty($client->date_of_birth))
                                        {{ __('· DOB:') }} {{ \Carbon\Carbon::parse($client->date_of_birth)->format('m/d/Y') }}
                                    @endif
                                </p>
                                @if(!empty($client->allergies) && !in_array(strtolower(trim($client->allergies)), ['none','nka','nkda','no known allergies','n/a','na'], true))
                                    <p style="margin-top:6px;display:inline-block;background:#fbe6e2;color:#9a2c1b;font-weight:700;font-size:14px;padding:4px 10px;border-radius:8px">
                                        {{ __('⚠ Allergies:') }} {{ \Illuminate\Support\Str::limit($client->allergies, 80) }}
                                    </p>
                                @endif
                            </div>
                            </div>

                            <div class="rounded-2xl bg-emerald-600 px-5 py-3 text-center shadow">
                                <p class="text-xs font-black uppercase text-emerald-100">{{ __('Active Meds') }}</p>
                                <p class="text-3xl font-black text-white">{{ $client->medications->count() }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="p-6">
                        @forelse($client->medications as $medication)
                            @php
                                $times = $medication->emar_times ?: ['Morning'];
                                if (!is_array($times)) {
                                    $times = ['Morning'];
                                }
                            @endphp

                            {{-- MEDICATION CARD --}}
                            <div class="mb-6 rounded-[1.6rem] border border-emerald-200 bg-emerald-50 p-5 shadow-sm">
                                <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                                    <div>
                                        <h3 class="text-2xl font-black text-slate-950">
                                            💊 {{ $medication->medication_name }}
                                        </h3>

                                        <p class="mt-2 text-sm font-black text-slate-700">
                                            {{ $medication->dose ?? 'Dose not recorded' }}
                                            @if($medication->route)
                                                · {{ $medication->route }}
                                            @endif
                                            @if($medication->frequency)
                                                · {{ $medication->frequency }}
                                            @endif
                                        </p>

                                        @if($medication->instructions)
                                            <p class="mt-3 rounded-2xl bg-white px-4 py-3 text-sm font-semibold text-slate-700 shadow-sm border border-slate-200">
                                                📝 {{ $medication->instructions }}
                                            </p>
                                        @endif
                                    </div>

                                    <div style="display:flex;flex-wrap:wrap;gap:8px">
                                    @if($medication->is_prn)
                                        <span class="rounded-full bg-amber-200 px-4 py-2 text-xs font-black text-amber-900">
                                            {{ __('PRN / AS NEEDED') }}
                                        </span>
                                    @endif
                                    @if($medication->is_controlled)
                                        <span style="border-radius:999px;background:#0f2e33;color:#fff;padding:6px 14px;font-size:12px;font-weight:800">🔒 {{ __('Controlled') }}</span>
                                    @endif
                                    @if($medication->stock_on_hand !== null)
                                        @php $daysLeft = \App\Support\MedStock::daysLeft($medication); @endphp
                                        <span style="border-radius:999px;padding:6px 14px;font-size:12px;font-weight:800;{{ \App\Support\MedStock::needsRefill($medication) ? 'background:#fbe6e2;color:#9a2c1b' : 'background:#fff;color:#44524f;border:1px solid #dce6e3' }}">
                                            {{ __('On hand') }}: {{ $medication->stock_on_hand }}@if($daysLeft !== null) · {{ $daysLeft }} {{ __('days') }}@endif
                                        </span>
                                    @endif
                                    </div>
                                </div>

                                @if($medication->is_prn)
                                    <div style="margin-top:18px;background:#fff;border:1px solid #dce6e3;border-radius:20px;padding:18px">
                                        @forelse(($prnToday[$medication->id] ?? collect()) as $dose)
                                            <p style="margin:0;padding:8px 0;border-bottom:1px solid #eef2f1;font-weight:700;color:#14272a;font-size:14px">
                                                {{ $dose->administered_at?->timezone(config('app.local_timezone'))->format('g:i A') }} ·
                                                {{ __(ucfirst(str_replace('_', ' ', $dose->status))) }}{{ $dose->caregiver ? ' · ' . $dose->caregiver->name : '' }}
                                                @if($dose->prn_reason)<span style="display:block;font-weight:400;color:#5b6f72">{{ __('Why') }}: {{ $dose->prn_reason }}</span>@endif
                                                @if($dose->prn_effect)<span style="display:block;font-weight:400;color:#0a5e52">{{ __('Result') }}: {{ __(\App\Models\EmarAdministration::PRN_EFFECTS[$dose->prn_effect] ?? $dose->prn_effect) }}{{ $dose->prn_effect_note ? ' · ' . $dose->prn_effect_note : '' }}</span>
                                                @elseif($dose->status === 'given')<span style="display:block;font-weight:400;color:#8a5a10">{{ __('Follow-up needed') }}</span>@endif
                                            </p>
                                        @empty
                                            <p style="margin:0;color:#5b6f72">{{ __('Not given today.') }}</p>
                                        @endforelse
                                        <form method="POST" action="{{ route('caregiver.emar.administer', $medication->id) }}" style="margin-top:14px;display:grid;gap:10px">
                                            @csrf
                                            <input type="hidden" name="scheduled_time" value="PRN">
                                            <input type="hidden" name="status" value="given">
                                            <input type="text" name="prn_reason" maxlength="300" required class="kc-input" style="width:100%" placeholder="{{ __('Why is it needed? e.g. pain 6/10 in knee') }}">
                                            <textarea name="notes" rows="2" class="kc-input" style="width:100%" placeholder="{{ __('Optional medication note') }}"></textarea>
                                            <button class="kc-btn kc-btn--primary kc-btn--block" style="background:#b7791f">{{ __('✍️ Give as-needed dose') }}</button>
                                        </form>
                                    </div>
                                @else
                                {{-- TIME / SIGNING CARDS --}}
                                <div class="mt-5 grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
                                    @foreach($times as $time)
                                        @php
                                            $key = $medication->id . '|' . $time;
                                            $record = optional($administrations->get($key))->first();

                                            $statusClass = 'bg-slate-200 text-slate-700';

                                            if ($record) {
                                                $statusClass = match($record->status) {
                                                    'given' => 'bg-emerald-200 text-emerald-900',
                                                    'refused' => 'bg-amber-200 text-amber-900',
                                                    'held' => 'bg-orange-200 text-orange-900',
                                                    'missed' => 'bg-red-200 text-red-900',
                                                    'side_effects' => 'bg-purple-200 text-purple-900',
                                                    default => 'bg-slate-200 text-slate-700',
                                                };
                                            }
                                        @endphp

                                        <div class="rounded-[1.5rem] border border-slate-200 bg-white p-5 shadow-md">
                                            <div class="flex items-center justify-between gap-3">
                                                <p class="text-xl font-black text-slate-900">
                                                    {{ $time }}
                                                </p>

                                                @if($record)
                                                    <span class="rounded-full px-3 py-1 text-xs font-black {{ $statusClass }}">
                                                        {{ strtoupper(str_replace('_', ' ', $record->status)) }}
                                                    </span>
                                                @else
                                                    <span class="rounded-full bg-slate-200 px-3 py-1 text-xs font-black text-slate-700">
                                                        {{ __('PENDING') }}
                                                    </span>
                                                @endif
                                            </div>

                                            @if($record)
                                                <div class="mt-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-3 py-3 text-xs font-bold text-emerald-900">
                                                    <div>{{ __('⏰ Exact Administration Time:') }} {{ optional($record->administered_at)->format('g:i A') }}</div>

                                                    @if($record->caregiver)
                                                        <div class="mt-1">{{ __('👤 Administered By:') }} {{ $record->caregiver->name }}</div>
                                                    @endif

                                                    <div class="mt-1">{{ __('📅 Date:') }} {{ optional($record->scheduled_date)->format('M d, Y') ?? now()->format('M d, Y') }}</div>
                                                </div>

                                                @if($record->notes)
                                                    <p class="mt-2 text-xs font-semibold text-slate-600">
                                                        {{ __('Note:') }} {{ $record->notes }}
                                                    </p>
                                                @endif
                                            @endif

                                            <form method="POST" action="{{ route('caregiver.emar.administer', $medication->id) }}" class="mt-4 space-y-3">
                                                @csrf

                                                <input type="hidden" name="scheduled_time" value="{{ $time }}">

                                                <select name="status"
                                                        required
                                                        class="w-full rounded-2xl border border-slate-300 bg-slate-50 px-4 py-3 text-sm font-black text-slate-800 focus:border-emerald-500 focus:ring-emerald-500">
                                                    <option value="given">{{ __('✅ Given') }}</option>
                                                    <option value="refused">{{ __('⚠ Refused') }}</option>
                                                    <option value="held">{{ __('⏸ Held') }}</option>
                                                    <option value="missed">{{ __('🚫 Missed') }}</option>
                                                    <option value="side_effects">{{ __('🤢 Side Effects') }}</option>
                                                </select>

                                                <textarea
                                                    name="notes"
                                                    rows="2"
                                                    class="w-full rounded-2xl border border-slate-300 bg-slate-50 px-4 py-3 text-sm font-semibold text-slate-800 focus:border-emerald-500 focus:ring-emerald-500"
                                                    placeholder="{{ __('Optional medication note') }}"></textarea>

                                                <button class="w-full rounded-2xl bg-emerald-700 px-5 py-3 text-base font-black text-white shadow-lg hover:bg-emerald-800">
                                                    {{ __('✍️ Sign Medication') }}
                                                </button>
                                            </form>
                                        </div>
                                    @endforeach
                                </div>
                                @endif
                            </div>
                        @empty
                            <div class="rounded-3xl border-2 border-dashed border-slate-300 bg-slate-50 p-8 text-center">
                                <p class="text-lg font-black text-slate-800">
                                    {{ __('No active medications recorded for this client.') }}
                                </p>
                                <p class="mt-2 text-sm font-semibold text-slate-500">
                                    {{ __('Once a provider adds active medications, they will appear here for caregiver signing.') }}
                                </p>
                            </div>
                        @endforelse
                    </div>
                </div>
            @empty
                <div class="rounded-[2rem] bg-white p-10 text-center shadow-xl border border-slate-200">
                    <p class="text-2xl font-black text-slate-800">{{ __('No clients found for this facility.') }}</p>
                    <p class="mt-2 text-slate-500">{{ __('Assign clients to this facility to begin eMAR medication tracking.') }}</p>
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection
