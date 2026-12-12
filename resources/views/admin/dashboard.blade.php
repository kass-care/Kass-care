@extends('layouts.admin')

@section('page_title', 'Command Center')

@section('content')
@php
    $dot = [
        'red' => 'bg-coral',
        'amber' => 'bg-amber-kc',
        'green' => 'bg-teal-kc',
    ];
    $statusText = [
        'red' => 'Needs help now',
        'amber' => 'Check soon',
        'green' => 'All good',
    ];
    $subLabel = fn ($s) => ucfirst(str_replace('_', ' ', $s ?: 'inactive'));
@endphp

<div class="mx-auto max-w-7xl space-y-8">

    {{-- WELCOME --}}
    <section class="rounded-2xl bg-ink px-6 py-8 text-white lg:px-10">
        <p class="text-xs font-bold uppercase tracking-[0.2em] text-teal-soft">{{ now(config('app.local_timezone'))->format('l, F j') }}</p>
        <h2 class="mt-2 font-display text-3xl font-bold lg:text-4xl">Good to see you, {{ explode(' ', auth()->user()->name ?? 'Admin')[0] }}.</h2>
        <p class="mt-3 max-w-2xl text-white/75">
            @if($needsAttention->isEmpty())
                Every facility looks healthy right now.
            @else
                {{ $needsAttention->count() }} {{ \Illuminate\Support\Str::plural('facility', $needsAttention->count()) }} need your attention. Start with the list below.
            @endif
        </p>
    </section>

    {{-- NUMBERS --}}
    <section aria-label="Platform numbers" class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="rounded-2xl border border-line bg-white p-5">
            <p class="text-sm font-bold text-muted">Facilities</p>
            <p class="mt-2 font-display text-4xl font-bold text-ink">{{ $kpis['facilities'] }}</p>
            <p class="mt-2 text-sm text-muted">{{ $kpis['facilities_paying'] }} paying · {{ $kpis['facilities_trial'] }} on trial</p>
        </div>
        <div class="rounded-2xl border {{ $kpis['facilities_blocked'] > 0 ? 'border-coral/40 bg-coral-soft' : 'border-line bg-white' }} p-5">
            <p class="text-sm font-bold {{ $kpis['facilities_blocked'] > 0 ? 'text-coral' : 'text-muted' }}">Blocked by billing</p>
            <p class="mt-2 font-display text-4xl font-bold {{ $kpis['facilities_blocked'] > 0 ? 'text-coral' : 'text-ink' }}">{{ $kpis['facilities_blocked'] }}</p>
            <p class="mt-2 text-sm text-muted">Past due, inactive or never paid</p>
        </div>
        <div class="rounded-2xl border border-line bg-white p-5">
            <p class="text-sm font-bold text-muted">Providers</p>
            <p class="mt-2 font-display text-4xl font-bold text-ink">{{ $kpis['providers'] }}</p>
            <p class="mt-2 text-sm text-muted">{{ $kpis['providers_solo'] }} Solo · {{ $kpis['providers_pro'] }} Pro</p>
        </div>
        <div class="rounded-2xl border border-line bg-white p-5">
            <p class="text-sm font-bold text-muted">Patients</p>
            <p class="mt-2 font-display text-4xl font-bold text-ink">{{ $kpis['patients'] }}</p>
            <p class="mt-2 text-sm text-muted">Across all facilities</p>
        </div>
        <div class="rounded-2xl border border-line bg-white p-5">
            <p class="text-sm font-bold text-muted">Visits added this week</p>
            <p class="mt-2 font-display text-4xl font-bold text-ink">{{ $kpis['visits_7d'] }}</p>
            <p class="mt-2 text-sm {{ $kpis['missed_7d'] > 0 ? 'font-bold text-amber-kc' : 'text-muted' }}">{{ $kpis['missed_7d'] }} missed</p>
        </div>
        <div class="rounded-2xl border border-line bg-white p-5">
            <p class="text-sm font-bold text-muted">Claims waiting on payers</p>
            <p class="mt-2 font-display text-4xl font-bold text-ink">{{ $kpis['claims_waiting'] }}</p>
            <p class="mt-2 text-sm text-muted">Real claims only, not test</p>
        </div>
        <div class="col-span-2 rounded-2xl border border-line bg-white p-5">
            <p class="text-sm font-bold text-muted">Quick links</p>
            <div class="mt-3 flex flex-wrap gap-2">
                <a href="{{ route('admin.facilities.index') }}" class="rounded-xl bg-teal-kc px-4 py-2.5 text-sm font-bold text-white hover:bg-teal-deep">All facilities</a>
                @if(Route::has('admin.facilities.create'))
                    <a href="{{ route('admin.facilities.create') }}" class="rounded-xl border border-line px-4 py-2.5 text-sm font-bold text-ink hover:bg-paper">Add facility</a>
                @endif
                <a href="{{ route('admin.providers.index') }}" class="rounded-xl border border-line px-4 py-2.5 text-sm font-bold text-ink hover:bg-paper">Providers</a>
                @if(Route::has('admin.audit.index'))
                    <a href="{{ route('admin.audit.index') }}" class="rounded-xl border border-line px-4 py-2.5 text-sm font-bold text-ink hover:bg-paper">Audit logs</a>
                @endif
            </div>
        </div>
    </section>

    <div class="grid grid-cols-1 gap-8 xl:grid-cols-3">

        {{-- NEEDS ATTENTION --}}
        <section class="xl:col-span-2 rounded-2xl border border-line bg-white" aria-labelledby="attention-title">
            <div class="flex items-center justify-between border-b border-line px-6 py-5">
                <div>
                    <h2 id="attention-title" class="font-display text-xl font-bold text-ink">Facilities that need help</h2>
                    <p class="text-sm text-muted">Worst first. Open one to fix it.</p>
                </div>
                <span class="rounded-full bg-paper px-3 py-1 text-sm font-bold text-ink">{{ $needsAttention->count() }}</span>
            </div>

            @forelse($needsAttention as $facility)
                @php $rep = $healthReport[$facility->id]; @endphp
                <div class="flex flex-col gap-3 border-b border-line px-6 py-5 last:border-b-0 sm:flex-row sm:items-start sm:justify-between">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="h-2.5 w-2.5 shrink-0 rounded-full {{ $dot[$rep['status']] }}" aria-hidden="true"></span>
                            <h3 class="truncate font-bold text-ink">{{ $facility->name }}</h3>
                            <span class="text-xs font-bold {{ $rep['status'] === 'red' ? 'text-coral' : 'text-amber-kc' }}">{{ $statusText[$rep['status']] }}</span>
                        </div>
                        <ul class="mt-2 space-y-1 text-sm text-ink/80">
                            @foreach($rep['issues'] as $issue)
                                <li class="flex gap-2">
                                    <span class="{{ $issue['level'] === 'red' ? 'text-coral' : 'text-amber-kc' }}" aria-hidden="true">•</span>
                                    <span>{{ $issue['text'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                    <a href="{{ route('admin.support.show', $facility) }}"
                       class="shrink-0 rounded-xl bg-ink px-4 py-2.5 text-center text-sm font-bold text-white hover:bg-ink-2">
                        Fix this
                    </a>
                </div>
            @empty
                <div class="px-6 py-12 text-center">
                    <p class="font-display text-lg font-bold text-teal-deep">Every facility looks healthy.</p>
                    <p class="mt-1 text-sm text-muted">Billing, staff, providers, visits and documents all check out.</p>
                </div>
            @endforelse
        </section>

        {{-- SIDE: SUPPORT HISTORY + ERRORS --}}
        <div class="space-y-8">
            <section class="rounded-2xl border border-line bg-white" aria-labelledby="support-title">
                <h2 id="support-title" class="border-b border-line px-6 py-5 font-display text-lg font-bold text-ink">Recent support actions</h2>
                @forelse($recentSupport as $log)
                    <div class="border-b border-line px-6 py-4 text-sm last:border-b-0">
                        <p class="font-bold text-ink">{{ $log->facility->name ?? 'Platform' }}</p>
                        <p class="mt-0.5 text-ink/80">{{ \Illuminate\Support\Str::limit($log->details, 110) }}</p>
                        <p class="mt-1 text-xs text-muted">{{ $log->user->name ?? 'System' }} · {{ $log->created_at?->diffForHumans() }}</p>
                    </div>
                @empty
                    <p class="px-6 py-6 text-sm text-muted">No support actions yet.</p>
                @endforelse
            </section>

            <section class="rounded-2xl border border-line bg-white" aria-labelledby="errors-title">
                <h2 id="errors-title" class="border-b border-line px-6 py-5 font-display text-lg font-bold text-ink">Latest app errors</h2>
                @forelse($recentErrors as $err)
                    <div class="border-b border-line px-6 py-4 text-sm last:border-b-0">
                        <p class="font-bold text-coral">{{ \Illuminate\Support\Str::limit($err->message, 90) }}</p>
                        <p class="mt-1 break-all text-xs text-muted">{{ $err->url ?? '' }} · {{ $err->created_at?->diffForHumans() }}</p>
                    </div>
                @empty
                    <p class="px-6 py-6 text-sm text-muted">No errors recorded.</p>
                @endforelse
            </section>
        </div>
    </div>

    {{-- ALL FACILITIES --}}
    <section class="rounded-2xl border border-line bg-white" aria-labelledby="all-title">
        <div class="border-b border-line px-6 py-5">
            <h2 id="all-title" class="font-display text-xl font-bold text-ink">All facilities</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-paper text-xs uppercase tracking-wider text-muted">
                    <tr>
                        <th scope="col" class="px-6 py-3">Facility</th>
                        <th scope="col" class="px-6 py-3">Health</th>
                        <th scope="col" class="px-6 py-3">Subscription</th>
                        <th scope="col" class="px-6 py-3 text-right">Patients</th>
                        <th scope="col" class="px-6 py-3 text-right">Staff</th>
                        <th scope="col" class="px-6 py-3 text-right">Providers</th>
                        <th scope="col" class="px-6 py-3"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($facilities as $facility)
                        @php $rep = $healthReport[$facility->id]; @endphp
                        <tr class="border-t border-line">
                            <td class="px-6 py-4 font-bold text-ink">{{ $facility->name }}</td>
                            <td class="px-6 py-4">
                                <span class="inline-flex items-center gap-2">
                                    <span class="h-2.5 w-2.5 rounded-full {{ $dot[$rep['status']] }}" aria-hidden="true"></span>
                                    {{ $statusText[$rep['status']] }}
                                </span>
                            </td>
                            <td class="px-6 py-4">{{ $subLabel($facility->subscription_status) }}</td>
                            <td class="px-6 py-4 text-right">{{ $rep['stats']['patients'] }}</td>
                            <td class="px-6 py-4 text-right">{{ $rep['stats']['admins'] + $rep['stats']['caregivers'] }}</td>
                            <td class="px-6 py-4 text-right">{{ $rep['stats']['providers'] }}</td>
                            <td class="px-6 py-4 text-right">
                                <a href="{{ route('admin.support.show', $facility) }}" class="font-bold text-teal-kc hover:text-teal-deep">Support</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-6 py-10 text-center text-muted">No facilities yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
