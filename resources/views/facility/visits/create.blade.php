<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Schedule Visit</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-950 text-white min-h-screen">
    <div class="max-w-5xl mx-auto px-6 py-10">
        <div class="flex items-center justify-between mb-8">
            <div>
                <h1 class="text-3xl font-bold">Schedule Visit</h1>
                <p class="mt-2 text-sm text-slate-400">
                    Facility: {{ $facility->name ?? 'Selected Facility' }}
                </p>
            </div>

            <a href="{{ route('facility.visits.index') }}"
               class="rounded-xl bg-white text-slate-900 px-6 py-3 font-semibold hover:bg-slate-200 transition">
                Back to Visits
            </a>
        </div>

        @if ($errors->any())
            <div class="mb-6 rounded-2xl border border-red-500/40 bg-red-500/10 px-5 py-4">
                <h2 class="font-semibold text-red-300 mb-2">Please fix the following:</h2>
                <ul class="list-disc pl-5 text-sm text-red-200 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="rounded-3xl border border-slate-800 bg-slate-900/80 shadow-2xl p-8">
            <form method="POST" action="{{ route('facility.visits.store') }}" class="space-y-6">
                @csrf

                <div>
                    <label for="client_id" class="block text-sm font-semibold text-slate-300 mb-2">
                        Client
                    </label>
                    <select
                        name="client_id"
                        id="client_id"
                        required
                        class="block w-full rounded-xl border border-slate-700 bg-slate-950 px-4 py-3 text-white focus:outline-none focus:ring-2 focus:ring-indigo-500"
                    >
                        <option value="">Select client</option>
                        @foreach ($clients as $client)
                            @php
                                $clientName = $client->name
                                    ?? trim(($client->first_name ?? '') . ' ' . ($client->last_name ?? ''));

                                if (!$clientName) {
                                    $clientName = 'Unnamed Client';
                                }
                            @endphp
                            <option value="{{ $client->id }}" {{ old('client_id') == $client->id ? 'selected' : '' }}>
                                {{ $clientName }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                          <div>
    <label for="provider_id" class="block text-sm font-semibold text-slate-300 mb-2">
        Provider
    </label>
    <select
        name="provider_id"
        id="provider_id"
        class="block w-full rounded-xl border border-slate-700 bg-slate-950 px-4 py-3 text-white focus:border-indigo-500 focus:outline-none"
    >
        <option value="">Select provider</option>
        @foreach ($providers as $provider)
            <option value="{{ $provider->id }}" {{ old('provider_id') == $provider->id ? 'selected' : '' }}>
                {{ $provider->name ?? 'Unnamed Provider' }}
            </option>
        @endforeach
    </select>
</div>

             <div style="margin-top:16px">
    <label class="block text-sm font-semibold text-slate-300 mb-2">
        Assign Caregivers
    </label>

    <div role="group" aria-label="Caregivers for this visit" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:8px">
        @forelse ($caregivers as $caregiver)
            <label style="display:flex;align-items:center;gap:10px;cursor:pointer" class="rounded-xl border border-slate-700 bg-slate-950 px-4 py-3 text-white has-[:checked]:border-indigo-400 has-[:checked]:bg-indigo-950">
                <input type="checkbox" name="caregiver_ids[]" value="{{ $caregiver->id }}" style="width:20px;height:20px;accent-color:#6366f1"
                    @checked(in_array($caregiver->id, (array) old('caregiver_ids', []))) onchange="this.parentElement.style.borderColor=this.checked?'#818cf8':''">
                <span style="font-weight:600">{{ $caregiver->name ?? 'Unnamed Caregiver' }}</span>
            </label>
        @empty
            <p class="text-sm text-slate-400">No caregivers yet. Add caregivers first.</p>
        @endforelse
    </div>
    <p class="mt-2 text-xs text-slate-400">Tick one or more caregivers.</p>
</div>

<div class="mt-6">
    <label class="block text-sm font-semibold text-slate-300 mb-3">
        Duty Templates
    </label>

    <div class="flex flex-wrap gap-2">
        @foreach($dutyTemplates as $template)
            <button
                type="button"
                onclick="insertDutyTemplate(`{{ addslashes($template->duties) }}`)"
                class="rounded-xl bg-indigo-600/20 border border-indigo-500/40 px-4 py-2 text-sm font-semibold text-indigo-200 hover:bg-indigo-600/30"
            >
                {{ $template->title }}
            </button>
        @endforeach
    </div>
</div>

<div class="mt-6">
    <label for="duties" class="block text-sm font-semibold text-slate-300 mb-2">
        Shift Duties / Instructions
    </label>

    <textarea
        name="duties"
        id="duties"
        rows="6"
        class="block w-full rounded-xl border border-slate-700 bg-slate-950 px-4 py-3 text-white focus:border-indigo-500 focus:outline-none"
        placeholder="Enter caregiver duties and shift instructions..."
    >{{ old('duties') }}</textarea>
</div>

<script>
function insertDutyTemplate(text) {
    const textarea = document.getElementById('duties');

    if (textarea.value.trim() !== '') {
        textarea.value += "\n\n";
    }

    textarea.value += text;
}
</script>
                </div>

                <div>
                    <label for="visit_date" class="block text-sm font-semibold text-slate-300 mb-2">
                        Visit Date
                    </label>
                    <input
                        type="date"
                        name="visit_date"
                        id="visit_date"
                        value="{{ old('visit_date', now(config('app.local_timezone'))->format('Y-m-d')) }}"
                        required
                        class="block w-full rounded-xl border border-slate-700 bg-slate-950 px-4 py-3 text-white focus:outline-none focus:ring-2 focus:ring-indigo-500"
                    >
                    <p id="visit-date-words" class="text-sm text-slate-400 mt-1"></p>
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div>@include('partials.time-12h', ['name' => 'scheduled_start', 'label' => 'Start time', 'value' => null, 'dark' => true])</div>
                    <div>@include('partials.time-12h', ['name' => 'scheduled_end', 'label' => 'End time', 'value' => null, 'dark' => true])
                        <p id="overnight-note" class="text-sm font-semibold text-amber-300 mt-2" style="display:none">🌙 Overnight shift: ends the next morning.</p></div>
                    <div>
                        <label for="service_code" class="block text-sm font-semibold text-slate-300 mb-2">Service</label>
                        <select name="service_code" id="service_code" class="block w-full rounded-xl border border-slate-700 bg-slate-950 px-4 py-3 text-white">
                            <option value="">General visit</option>
                            @foreach(config('home_care.services') as $code => $label)
                                <option value="{{ $code }}" @selected(old('service_code') === $code)>{{ $code }} · {{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label for="status" class="block text-sm font-semibold text-slate-300 mb-2">
                        Status
                    </label>
                    <select
                        name="status"
                        id="status"
                        class="block w-full rounded-xl border border-slate-700 bg-slate-950 px-4 py-3 text-white focus:outline-none focus:ring-2 focus:ring-indigo-500"
                    >
                        <option value="scheduled" {{ old('status', 'scheduled') === 'scheduled' ? 'selected' : '' }}>
                            Scheduled
                        </option>
                        <option value="in_progress" {{ old('status') === 'in_progress' ? 'selected' : '' }}>
                            In Progress
                        </option>
                        <option value="completed" {{ old('status') === 'completed' ? 'selected' : '' }}>
                            Completed
                        </option>
                    </select>
                </div>

                <div class="pt-2">
                    <button
                        type="submit"
                        class="rounded-xl bg-indigo-600 px-8 py-3 font-semibold text-white hover:bg-indigo-700 transition"
                    >
                        Create Visit
                    </button>
                </div>
            </form>
        </div>
    </div>
<script>
(function () {
    var t = function (n) { var h = document.getElementById(n + '_h'); if (!h || h.value === '') return null;
        var f = h.form, m = +f.elements[n + '_m'].value, ap = f.elements[n + '_ap'].value; return (+h.value % 12 + (ap === 'PM' ? 12 : 0)) * 60 + m; };
    var check = function () { var s = t('scheduled_start'), e = t('scheduled_end'), note = document.getElementById('overnight-note');
        if (note) note.style.display = (s !== null && e !== null && e < s) ? 'block' : 'none'; };
    document.querySelectorAll('[data-time]').forEach(function (el) { el.addEventListener('change', check); });
    var d = document.getElementById('visit_date'), w = document.getElementById('visit-date-words');
    var say = function () { if (!d || !w || !d.value) return; var p = d.value.split('-');
        w.textContent = new Date(+p[0], +p[1] - 1, +p[2]).toLocaleDateString('en-US', { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' }); };
    if (d) d.addEventListener('change', say); say(); check();
})();
</script>
</body>
</html>

