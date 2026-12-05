<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('page_title', 'Command Center') · {{ config('app.name', 'KASSCare') }} Super Admin</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=atkinson-hyperlegible:400,700|bricolage-grotesque:600,700&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        // KassCare palette, same as the rest of the app (public/css/kasscare-theme.css)
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        ink: { DEFAULT: '#0f2e33', 2: '#173f45', 3: '#22545b' },
                        teal: { kc: '#0e7c6b', deep: '#0a5e52', soft: '#cfe7df', mint: '#e3f1ec' },
                        paper: '#f5f8f7',
                        line: '#dce6e3',
                        muted: '#5b6f72',
                        coral: { DEFAULT: '#c2412d', soft: '#fbe6e2' },
                        amber: { kc: '#94610f', soft: '#fbf1dc' },
                    },
                    fontFamily: {
                        sans: ['"Atkinson Hyperlegible"', 'system-ui', 'sans-serif'],
                        display: ['"Bricolage Grotesque"', '"Atkinson Hyperlegible"', 'system-ui', 'sans-serif'],
                    },
                },
            },
        };
    </script>
    <style>
        .sa-scroll::-webkit-scrollbar { width: 6px; }
        .sa-scroll::-webkit-scrollbar-thumb { background: rgba(255,255,255,.15); border-radius: 9999px; }
    </style>
</head>
<body class="bg-paper font-sans text-ink antialiased">
@php
    // Menu: [label, route name, active pattern, icon path]
    $saMenu = [
        'Overview' => [
            ['Command Center', 'admin.dashboard', 'admin.dashboard', 'M3 12l9-8 9 8M5 10v10h5v-6h4v6h5V10'],
            ['Audit Logs', 'admin.audit.index', 'admin.audit.*', 'M9 5h10M9 12h10M9 19h10M4 5h.01M4 12h.01M4 19h.01'],
            ['Billing', 'billing.index', 'billing.*', 'M3 7h18v10H3zM3 11h18'],
        ],
        'Operations' => [
            ['Facilities', 'admin.facilities.index', 'admin.facilities.*|admin.support.*', 'M4 21V7l8-4 8 4v14M9 21v-6h6v6'],
            ['Providers', 'admin.providers.index', 'admin.providers.*', 'M12 12a4 4 0 100-8 4 4 0 000 8zM4 21a8 8 0 0116 0'],
            ['Caregivers', 'admin.caregivers.index', 'admin.caregivers.*', 'M17 20a5 5 0 00-10 0M12 13a4 4 0 100-8 4 4 0 000 8zM20 20a4 4 0 00-3-3.9M17 5.1a4 4 0 010 7.8'],
            ['Patients', 'admin.clients.index', 'admin.clients.*', 'M12 21s-7-4.4-7-10a4 4 0 017-2.6A4 4 0 0119 11c0 5.6-7 10-7 10z'],
            ['Visits', 'admin.visits.index', 'admin.visits.*', 'M8 3v4M16 3v4M3 9h18M5 5h14v16H5z'],
            ['Tasks', 'admin.tasks.index', 'admin.tasks.*', 'M9 11l3 3 8-8M4 12v7h16'],
        ],
        'Compliance' => [
            ['Compliance', 'compliance.dashboard', 'compliance.*', 'M12 3l8 3v6c0 4.5-3.4 8-8 9-4.6-1-8-4.5-8-9V6z'],
            ['Facility Cycles', 'facility-provider-cycles.index', 'facility-provider-cycles.*', 'M4 12a8 8 0 0114-5.3M20 12a8 8 0 01-14 5.3M18 3v4h-4M6 21v-4h4'],
            ['Alerts', 'alerts.index', 'alerts.*', 'M12 4a6 6 0 016 6v4l2 3H4l2-3v-4a6 6 0 016-6zM10 20h4'],
        ],
    ];
    $saUser = auth()->user();
@endphp

<div class="min-h-screen lg:flex">

    {{-- SIDEBAR --}}
    <aside id="sa-sidebar"
           class="fixed inset-y-0 left-0 z-40 w-72 -translate-x-full bg-ink text-white transition-transform lg:static lg:translate-x-0 flex flex-col">
        <div class="flex items-center justify-between px-6 py-6 border-b border-white/10">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-teal-kc font-display text-lg font-bold">K</span>
                <span>
                    <span class="block font-display text-xl font-bold leading-none">KASS<span class="text-teal-soft">Care</span></span>
                    <span class="mt-1 block text-[11px] uppercase tracking-[0.2em] text-white/60">Super Admin</span>
                </span>
            </a>
            <button type="button" class="lg:hidden rounded-lg p-2 text-white/70 hover:bg-white/10"
                    onclick="document.getElementById('sa-sidebar').classList.add('-translate-x-full')" aria-label="Close menu">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>

        <nav class="sa-scroll flex-1 overflow-y-auto px-4 py-5 space-y-6" aria-label="Super admin">
            @foreach($saMenu as $section => $items)
                <div>
                    <p class="px-3 mb-2 text-[11px] font-bold uppercase tracking-[0.2em] text-white/40">{{ $section }}</p>
                    <div class="space-y-1">
                        @foreach($items as $menuItem)
                            @php [$label, $routeName, $pattern, $iconPath] = $menuItem; @endphp
                            @if(Route::has($routeName))
                                @php $isActive = request()->routeIs(...explode('|', $pattern)); @endphp
                                <a href="{{ route($routeName) }}"
                                   @if($isActive) aria-current="page" @endif
                                   class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-bold transition
                                          {{ $isActive ? 'bg-teal-kc text-white' : 'text-white/75 hover:bg-white/10 hover:text-white' }}">
                                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $iconPath }}"/></svg>
                                    <span>{{ $label }}</span>
                                </a>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endforeach
        </nav>

        <div class="border-t border-white/10 px-6 py-5">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/10 font-bold">
                    {{ strtoupper(substr($saUser->name ?? 'A', 0, 1)) }}
                </span>
                <span class="min-w-0">
                    <span class="block truncate text-sm font-bold">{{ $saUser->name ?? 'Super Admin' }}</span>
                    <span class="block truncate text-xs text-white/60">{{ $saUser->email ?? '' }}</span>
                </span>
            </div>
        </div>
    </aside>

    {{-- MAIN --}}
    <div class="flex min-w-0 flex-1 flex-col">
        <header class="sticky top-0 z-30 border-b border-line bg-white/95 backdrop-blur">
            <div class="flex items-center justify-between gap-4 px-5 py-4 lg:px-8">
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button" class="lg:hidden rounded-lg border border-line p-2 text-ink"
                            onclick="document.getElementById('sa-sidebar').classList.remove('-translate-x-full')" aria-label="Open menu">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                    </button>
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-muted">KassCare Platform</p>
                        <h1 class="truncate font-display text-xl font-bold text-ink lg:text-2xl">@yield('page_title', 'Command Center')</h1>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    @if(session('facility_id'))
                        <form method="POST" action="{{ route('clear.facility') }}" class="hidden sm:block">
                            @csrf
                            <button type="submit" class="rounded-xl border border-amber-kc/30 bg-amber-soft px-3 py-2 text-sm font-bold text-amber-kc hover:bg-amber-soft/70"
                                    title="You are working inside this facility">
                                In: {{ session('facility_name', 'Facility') }} · Exit
                            </button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="rounded-xl border border-line bg-white px-4 py-2 text-sm font-bold text-ink hover:bg-paper">
                            Log out
                        </button>
                    </form>
                </div>
            </div>
        </header>

        {{-- MESSAGES --}}
        <div class="px-5 pt-6 lg:px-8" role="status">
            @if(session('success'))
                <div class="mb-4 rounded-xl border border-teal-soft bg-teal-mint px-5 py-4 text-sm font-bold text-teal-deep">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="mb-4 rounded-xl border border-coral/30 bg-coral-soft px-5 py-4 text-sm font-bold text-coral">
                    {{ session('error') }}
                </div>
            @endif

            @if($errors->any())
                <div class="mb-4 rounded-xl border border-coral/30 bg-coral-soft px-5 py-4">
                    <p class="text-sm font-bold text-coral">Please fix the following:</p>
                    <ul class="mt-2 list-disc pl-5 text-sm text-coral">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        <main class="flex-1 px-5 pb-10 pt-2 lg:px-8">
            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
