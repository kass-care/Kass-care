@extends('layouts.admin')

@section('page_title', 'Facility Support')

@section('content')
@php
    $status = $report['status'];
    $stats = $report['stats'];
    $sub = $facility->subscription_status ?: 'inactive';
    $badge = [
        'red' => 'bg-coral-soft text-coral border-coral/30',
        'amber' => 'bg-amber-soft text-amber-kc border-amber-kc/30',
        'green' => 'bg-teal-mint text-teal-deep border-teal-soft',
    ][$status];
    $badgeText = ['red' => 'Needs help now', 'amber' => 'Check soon', 'green' => 'All good'][$status];
    $actionLabels = [
        'access_granted' => 'Free access given',
        'status_changed' => 'Subscription changed',
        'facility_on' => 'Switched on',
        'facility_off' => 'Switched off',
        'password_reset_sent' => 'Password reset sent',
        'password_reset_failed' => 'Password reset failed',
        'provider_linked' => 'Provider linked',
        'provider_unlinked' => 'Provider unlinked',
        'note' => 'Note',
        'facility_deleted' => 'Sign-up deleted',
    ];
    $input = 'w-full rounded-xl border border-line bg-white px-3 py-2.5 text-sm text-ink focus:border-teal-kc focus:outline-none focus:ring-2 focus:ring-teal-soft';
    $lbl = 'block text-sm font-bold text-ink mb-1';
    $statTiles = [
        'Patients' => $stats['patients'],
        'Admins' => $stats['admins'],
        'Caregivers' => $stats['caregivers'],
        'Providers' => $stats['providers'],
        'Visits (30 days)' => $stats['visits_30d'],
        'Missed (14 days)' => $stats['missed_visits_14d'],
    ];
@endphp

<div class="mx-auto max-w-7xl space-y-8">

    <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center gap-1 text-sm font-bold text-teal-kc hover:text-teal-deep">
        <span aria-hidden="true">←</span> Command Center
    </a>

    {{-- HEADER --}}
    <section class="rounded-2xl border border-line bg-white p-6 lg:p-8">
        <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
            <div>
                <span class="inline-flex rounded-full border px-3 py-1 text-xs font-bold {{ $badge }}">{{ $badgeText }}</span>
                <h2 class="mt-3 font-display text-3xl font-bold text-ink">{{ $facility->name }}</h2>
                <p class="mt-2 text-sm text-muted">
                    {{ collect([$facility->contact_person, $facility->email, $facility->phone])->filter()->implode(' · ') ?: 'No contact details saved.' }}
                </p>
                <p class="mt-1 text-sm text-muted">
                    Subscription: <strong class="text-ink">{{ ucfirst(str_replace('_', ' ', $sub)) }}</strong>
                    @if($sub === 'trialing' && $facility->trial_ends_at)
                        until {{ $facility->trial_ends_at->format('M j, Y') }}
                    @endif
                    · Plan: <strong class="text-ink">{{ config('plans.' . ($facility->plan ?? ''), [])['name'] ?? ($facility->plan ?: 'none') }}</strong>
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                <form method="POST" action="{{ route('select.facility', $facility) }}">
                    @csrf
                    <button type="submit" class="rounded-xl bg-ink px-4 py-2.5 text-sm font-bold text-white hover:bg-ink-2">
                        Open as this facility
                    </button>
                </form>
                @if(Route::has('admin.facilities.edit'))
                    <a href="{{ route('admin.facilities.edit', $facility) }}" class="rounded-xl border border-line px-4 py-2.5 text-sm font-bold text-ink hover:bg-paper">Edit details</a>
                @endif
            </div>
        </div>

        <dl class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
            @foreach($statTiles as $name => $value)
                <div class="rounded-xl bg-paper px-4 py-3">
                    <dt class="text-xs font-bold text-muted">{{ $name }}</dt>
                    <dd class="mt-1 font-display text-2xl font-bold text-ink">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>
    </section>

    <div class="grid grid-cols-1 gap-8 xl:grid-cols-3">
        <div class="space-y-8 xl:col-span-2">

            {{-- PROBLEMS --}}
            <section class="rounded-2xl border border-line bg-white p-6" aria-labelledby="problems-title">
                <h3 id="problems-title" class="font-display text-xl font-bold text-ink">What's wrong</h3>
                @if(empty($report['issues']))
                    <p class="mt-3 text-sm font-bold text-teal-deep">Nothing. Billing, staff, providers, visits and documents all check out.</p>
                @else
                    <ul class="mt-4 space-y-3">
                        @foreach($report['issues'] as $issue)
                            <li class="flex gap-3 rounded-xl border px-4 py-3 text-sm
                                {{ $issue['level'] === 'red' ? 'border-coral/30 bg-coral-soft text-coral' : 'border-amber-kc/30 bg-amber-soft text-amber-kc' }}">
                                <span class="font-bold">{{ $issue['level'] === 'red' ? 'Urgent' : 'Check' }}</span>
                                <span class="text-ink">{{ $issue['text'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            {{-- STAFF --}}
            <section class="rounded-2xl border border-line bg-white" aria-labelledby="staff-title">
                <div class="border-b border-line px-6 py-5">
                    <h3 id="staff-title" class="font-display text-xl font-bold text-ink">Staff accounts</h3>
                    <p class="text-sm text-muted">Locked out? Send them a password reset email. You never see their password.</p>
                </div>
                @forelse($staff as $person)
                    <div class="flex flex-col gap-3 border-b border-line px-6 py-4 last:border-b-0 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <p class="font-bold text-ink">{{ $person->name }}
                                <span class="ml-1 rounded-full bg-paper px-2 py-0.5 text-xs font-bold text-muted">{{ ucfirst($person->role) }}</span>
                            </p>
                            <p class="truncate text-sm text-muted">{{ $person->email }}</p>
                        </div>
                        <form method="POST" action="{{ route('admin.support.password-reset', [$facility, $person]) }}">
                            @csrf
                            <button type="submit" class="rounded-xl border border-line px-4 py-2 text-sm font-bold text-ink hover:bg-paper">
                                Send password reset
                            </button>
                        </form>
                    </div>
                @empty
                    <p class="px-6 py-6 text-sm text-coral">No staff accounts. This facility has nobody who can sign in.</p>
                @endforelse
            </section>

            {{-- PROVIDERS --}}
            <section class="rounded-2xl border border-line bg-white" aria-labelledby="providers-title">
                <div class="border-b border-line px-6 py-5">
                    <h3 id="providers-title" class="font-display text-xl font-bold text-ink">Providers at this facility</h3>
                </div>
                @forelse($linkedProviders as $provider)
                    <div class="flex flex-col gap-3 border-b border-line px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <p class="font-bold text-ink">{{ $provider->name }}
                                <span class="ml-1 rounded-full bg-paper px-2 py-0.5 text-xs font-bold text-muted">{{ config('plans.' . ($provider->plan ?? ''), [])['name'] ?? 'No plan' }}</span>
                            </p>
                            <p class="truncate text-sm text-muted">{{ $provider->email }}</p>
                        </div>
                        <div class="flex gap-2">
                            <form method="POST" action="{{ route('admin.support.password-reset', [$facility, $provider]) }}">
                                @csrf
                                <button type="submit" class="rounded-xl border border-line px-3 py-2 text-sm font-bold text-ink hover:bg-paper">Password reset</button>
                            </form>
                            <form method="POST" action="{{ route('admin.support.unlink-provider', [$facility, $provider]) }}"
                                  onsubmit="return confirm('Unlink {{ addslashes($provider->name) }} from this facility?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-xl border border-coral/30 px-3 py-2 text-sm font-bold text-coral hover:bg-coral-soft">Unlink</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="border-b border-line px-6 py-5 text-sm text-amber-kc">No provider linked yet.</p>
                @endforelse

                @if($otherProviders->isNotEmpty())
                    <form method="POST" action="{{ route('admin.support.link-provider', $facility) }}" class="flex flex-col gap-3 px-6 py-5 sm:flex-row sm:items-end">
                        @csrf
                        <div class="flex-1">
                            <label for="provider_id" class="{{ $lbl }}">Link a provider</label>
                            <select id="provider_id" name="provider_id" required class="{{ $input }}">
                                <option value="">Choose a provider…</option>
                                @foreach($otherProviders as $provider)
                                    <option value="{{ $provider->id }}">{{ $provider->name }} ({{ $provider->email }})</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="rounded-xl bg-teal-kc px-5 py-2.5 text-sm font-bold text-white hover:bg-teal-deep">Link</button>
                    </form>
                @endif
            </section>
        </div>

        {{-- FIX-IT TOOLS --}}
        <div class="space-y-8">
            <section class="rounded-2xl border border-line bg-white p-6" aria-labelledby="access-title">
                <h3 id="access-title" class="font-display text-lg font-bold text-ink">Give free access</h3>
                <p class="mt-1 text-sm text-muted">Unlocks the facility right away, as a trial. Use it while a payment problem is being sorted out.</p>
                <form method="POST" action="{{ route('admin.support.grant-access', $facility) }}" class="mt-4 space-y-3">
                    @csrf
                    <div>
                        <label for="days" class="{{ $lbl }}">For how long</label>
                        <select id="days" name="days" class="{{ $input }}">
                            @foreach([7, 14, 30, 60, 90] as $d)
                                <option value="{{ $d }}" @selected($d === 14)>{{ $d }} days</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="grant_reason" class="{{ $lbl }}">Reason (optional)</label>
                        <input id="grant_reason" name="reason" type="text" maxlength="255" class="{{ $input }}" placeholder="Card failed, fixing it this week">
                    </div>
                    <button type="submit" class="w-full rounded-xl bg-teal-kc px-4 py-2.5 text-sm font-bold text-white hover:bg-teal-deep">Give access</button>
                </form>
            </section>

            <section class="rounded-2xl border border-line bg-white p-6" aria-labelledby="status-title">
                <h3 id="status-title" class="font-display text-lg font-bold text-ink">Change subscription status</h3>
                <p class="mt-1 text-sm text-muted">For when billing was sorted out outside Stripe. Stripe can change it again later.</p>
                <form method="POST" action="{{ route('admin.support.status', $facility) }}" class="mt-4 space-y-3">
                    @csrf
                    <div>
                        <label for="status" class="{{ $lbl }}">New status</label>
                        <select id="status" name="status" class="{{ $input }}">
                            @foreach(['active' => 'Active (paid)', 'trialing' => 'Trial', 'past_due' => 'Past due', 'inactive' => 'Inactive (blocked)'] as $value => $text)
                                <option value="{{ $value }}" @selected($sub === $value)>{{ $text }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="status_reason" class="{{ $lbl }}">Reason</label>
                        <input id="status_reason" name="reason" type="text" required maxlength="255" class="{{ $input }}" placeholder="Paid by bank transfer">
                    </div>
                    <button type="submit" class="w-full rounded-xl bg-ink px-4 py-2.5 text-sm font-bold text-white hover:bg-ink-2">Save status</button>
                </form>
            </section>

            @if($canSwitchOff)
                <section class="rounded-2xl border border-coral/30 bg-white p-6" aria-labelledby="onoff-title">
                    <h3 id="onoff-title" class="font-display text-lg font-bold text-ink">
                        {{ $facility->is_active === false ? 'Switch facility back on' : 'Switch facility off' }}
                    </h3>
                    <p class="mt-1 text-sm text-muted">
                        {{ $facility->is_active === false ? 'The facility is off.' : 'Use only for serious problems, such as misuse.' }}
                    </p>
                    <form method="POST" action="{{ route('admin.support.toggle-active', $facility) }}" class="mt-4 space-y-3"
                          @if($facility->is_active !== false) onsubmit="return confirm('Switch {{ addslashes($facility->name) }} off?')" @endif>
                        @csrf
                        <div>
                            <label for="toggle_reason" class="{{ $lbl }}">Reason</label>
                            <input id="toggle_reason" name="reason" type="text" required maxlength="255" class="{{ $input }}">
                        </div>
                        <button type="submit"
                                class="w-full rounded-xl px-4 py-2.5 text-sm font-bold text-white {{ $facility->is_active === false ? 'bg-teal-kc hover:bg-teal-deep' : 'bg-coral hover:opacity-90' }}">
                            {{ $facility->is_active === false ? 'Switch on' : 'Switch off' }}
                        </button>
                    </form>
                </section>
            @endif

            @if($isEmpty)
                <section class="rounded-2xl border border-coral/30 bg-coral-soft p-6" aria-labelledby="delete-title">
                    <h3 id="delete-title" class="font-display text-lg font-bold text-coral">Delete this empty sign-up</h3>
                    <p class="mt-1 text-sm text-ink/80">For fake or test sign-ups. Allowed only because this facility has no patients and no visits. Its admin and caregiver logins are deleted too. This cannot be undone.</p>
                    <form method="POST" action="{{ route('admin.support.delete-empty', $facility) }}" class="mt-4 space-y-3">
                        @csrf
                        @method('DELETE')
                        <div>
                            <label for="confirm" class="{{ $lbl }}">Type DELETE to confirm</label>
                            <input id="confirm" name="confirm" type="text" required autocomplete="off" class="{{ $input }}">
                        </div>
                        <button type="submit" class="w-full rounded-xl bg-coral px-4 py-2.5 text-sm font-bold text-white hover:opacity-90">Delete sign-up</button>
                    </form>
                </section>
            @endif

            <section class="rounded-2xl border border-line bg-white" aria-labelledby="history-title">
                <div class="border-b border-line p-6">
                    <h3 id="history-title" class="font-display text-lg font-bold text-ink">Support history</h3>
                    <form method="POST" action="{{ route('admin.support.note', $facility) }}" class="mt-4 space-y-3">
                        @csrf
                        <label for="note" class="sr-only">Support note</label>
                        <textarea id="note" name="note" rows="3" required maxlength="2000" class="{{ $input }}"
                                  placeholder="What did the facility report, and what did you do?"></textarea>
                        <button type="submit" class="rounded-xl border border-line px-4 py-2 text-sm font-bold text-ink hover:bg-paper">Save note</button>
                    </form>
                </div>
                @forelse($logs as $log)
                    <div class="border-b border-line px-6 py-4 text-sm last:border-b-0">
                        <p class="font-bold text-ink">{{ $actionLabels[$log->action] ?? ucfirst(str_replace('_', ' ', $log->action)) }}</p>
                        <p class="mt-0.5 whitespace-pre-line text-ink/80">{{ $log->details }}</p>
                        <p class="mt-1 text-xs text-muted">{{ $log->user->name ?? 'System' }} · {{ $log->created_at?->format('M j, Y g:i A') }}</p>
                    </div>
                @empty
                    <p class="px-6 py-5 text-sm text-muted">No history yet.</p>
                @endforelse
            </section>
        </div>
    </div>
</div>
@endsection
