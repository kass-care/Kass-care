@extends('layouts.admin')
@section('page_title', 'Edit visit')

@section('content')
@php $d = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->format('Y-m-d') : ''; @endphp
<div class="mx-auto max-w-3xl">
    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <b>Please fix:</b>
            <ul class="mt-1 list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif
    <form method="POST" action="{{ route('admin.visits.update', $visit) }}" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-5">
        @csrf
        @method('PUT')
        <div class="grid gap-5 sm:grid-cols-2">
            <label class="block text-sm font-semibold text-slate-700">Client
                <select name="client_id" required class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2.5">
                    @foreach ($clients as $c)
                        <option value="{{ $c->id }}" @selected(old('client_id', $visit->client_id) == $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-sm font-semibold text-slate-700">Caregiver
                <select name="caregiver_id" required class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2.5">
                    @foreach ($caregivers as $cg)
                        <option value="{{ $cg->id }}" @selected(old('caregiver_id', $visit->caregiver_id) == $cg->id)>{{ $cg->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-sm font-semibold text-slate-700">Date
                <input type="date" name="visit_date" required value="{{ old('visit_date', $d($visit->visit_date)) }}" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2.5">
            </label>
            <label class="block text-sm font-semibold text-slate-700">Status
                <select name="status" required class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2.5">
                    @foreach (['scheduled' => 'Scheduled', 'in_progress' => 'In progress', 'completed' => 'Completed', 'missed' => 'Missed', 'cancelled' => 'Cancelled'] as $v => $l)
                        <option value="{{ $v }}" @selected(old('status', $visit->status) === $v)>{{ $l }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>@include('partials.time-12h', ['name' => 'scheduled_start', 'label' => 'Start time', 'value' => $visit->scheduled_start ? substr($visit->scheduled_start, 0, 5) : null])</div>
            <div>@include('partials.time-12h', ['name' => 'scheduled_end', 'label' => 'End time (earlier than start = next morning)', 'value' => $visit->scheduled_end ? substr($visit->scheduled_end, 0, 5) : null])</div>
        </div>
        <label class="block text-sm font-semibold text-slate-700">Activity
            <input type="text" name="activity" required maxlength="255" value="{{ old('activity', $visit->activity) }}" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2.5">
        </label>
        <div class="flex gap-3">
            <button type="submit" class="rounded-xl bg-teal-700 px-5 py-2.5 font-semibold text-white hover:bg-teal-800">Save visit</button>
            <a href="{{ route('admin.visits.index') }}" class="rounded-xl border border-slate-300 px-5 py-2.5 font-semibold text-slate-700">Cancel</a>
        </div>
    </form>
</div>
@endsection
