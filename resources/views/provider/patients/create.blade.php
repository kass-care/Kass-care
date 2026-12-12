@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto px-4 py-8">

    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.25em] text-indigo-600">
                Provider Patient Registry
            </p>

            <h1 class="mt-2 text-3xl font-bold text-slate-900">
                New Provider Patient
            </h1>

            <p class="mt-2 text-sm text-slate-600">
                This patient will belong directly to your provider account and will
                not be assigned to a facility.
            </p>
        </div>

        <a href="{{ route('provider.patients.index') }}"
           class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
            Back to My Patients
        </a>
    </div>

    @if ($errors->any())
        <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 p-5 text-red-800">
            <p class="font-bold">Please correct the following:</p>

            <ul class="mt-2 list-disc space-y-1 pl-5 text-sm">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST"
          action="{{ route('provider.patients.store') }}"
          class="space-y-6">
        @csrf

        <section class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            <h2 class="text-xl font-bold text-slate-900">
                Patient Information
            </h2>

            <div class="mt-6 grid grid-cols-1 gap-5 md:grid-cols-2">

                <div class="md:col-span-2">
                    <label for="name" class="block text-sm font-semibold text-slate-700">
                        Full name <span class="text-red-600">*</span>
                    </label>

                    <input id="name"
                           name="name"
                           type="text"
                           required
                           autofocus
                           value="{{ old('name') }}"
                           class="mt-2 w-full rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                </div>

                <div>
                    <label for="date_of_birth" class="block text-sm font-semibold text-slate-700">
                        Date of birth
                    </label>

                    <input id="date_of_birth"
                           name="date_of_birth"
                           type="date"
                           max="{{ now(config('app.local_timezone'))->toDateString() }}"
                           value="{{ old('date_of_birth') }}"
                           class="mt-2 w-full rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                </div>

                <div>
                    <label for="gender" class="block text-sm font-semibold text-slate-700">
                        Gender
                    </label>

                    <select id="gender"
                            name="gender"
                            class="mt-2 w-full rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Select gender</option>
                        <option value="Female" @selected(old('gender') === 'Female')>Female</option>
                        <option value="Male" @selected(old('gender') === 'Male')>Male</option>
                        <option value="Non-binary" @selected(old('gender') === 'Non-binary')>Non-binary</option>
                        <option value="Other" @selected(old('gender') === 'Other')>Other</option>
                        <option value="Prefer not to say" @selected(old('gender') === 'Prefer not to say')>
                            Prefer not to say
                        </option>
                    </select>
                </div>

                <div>
                    <label for="email" class="block text-sm font-semibold text-slate-700">
                        Email
                    </label>

                    <input id="email"
                           name="email"
                           type="email"
                           value="{{ old('email') }}"
                           class="mt-2 w-full rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                </div>

                <div>
                    <label for="phone" class="block text-sm font-semibold text-slate-700">
                        Phone
                    </label>

                    <input id="phone"
                           name="phone"
                           type="text"
                           value="{{ old('phone') }}"
                           class="mt-2 w-full rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                </div>

                <div>
                    <label for="height" class="block text-sm font-semibold text-slate-700">
                        Height in inches
                    </label>

                    <input id="height"
                           name="height"
                           type="number"
                           step="0.01"
                           min="12"
                           max="96"
                           placeholder="Example: 72"
                           value="{{ old('height') }}"
                           class="mt-2 w-full rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">

                    <p class="mt-1 text-xs text-slate-500">
                        Enter height in inches. Example: 72 inches equals 6 feet.
                    </p>
                </div>

                <div>
                    <label for="weight" class="block text-sm font-semibold text-slate-700">
                        Weight in pounds
                    </label>

                    <input id="weight"
                           name="weight"
                           type="number"
                           step="0.01"
                           min="1"
                           max="1500"
                           placeholder="Example: 202"
                           value="{{ old('weight') }}"
                           class="mt-2 w-full rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">

                    <p class="mt-1 text-xs text-slate-500">
                        Enter the patient’s weight in pounds.
                    </p>
                </div>

            </div>
        </section>

        <section class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            <h2 class="text-xl font-bold text-slate-900">
                Clinical Information
            </h2>

            <div class="mt-6 space-y-5">

                <div>
                    <label for="chief_complaint" class="block text-sm font-semibold text-slate-700">
                        Chief complaint
                    </label>

                    <textarea id="chief_complaint"
                              name="chief_complaint"
                              rows="3"
                              class="mt-2 w-full rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">{{ old('chief_complaint') }}</textarea>
                </div>

                <div>
                    <label for="allergies" class="block text-sm font-semibold text-slate-700">
                        Allergies
                    </label>

                    <textarea id="allergies"
                              name="allergies"
                              rows="3"
                              class="mt-2 w-full rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">{{ old('allergies') }}</textarea>
                </div>

                <div>
                    <label for="medical_history" class="block text-sm font-semibold text-slate-700">
                        Medical history
                    </label>

                    <textarea id="medical_history"
                              name="medical_history"
                              rows="4"
                              class="mt-2 w-full rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">{{ old('medical_history') }}</textarea>
                </div>

                <div>
                    <label for="family_history" class="block text-sm font-semibold text-slate-700">
                        Family history
                    </label>

                    <textarea id="family_history"
                              name="family_history"
                              rows="4"
                              class="mt-2 w-full rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">{{ old('family_history') }}</textarea>
                </div>

                <div>
                    <label for="social_history" class="block text-sm font-semibold text-slate-700">
                        Social history
                    </label>

                    <textarea id="social_history"
                              name="social_history"
                              rows="4"
                              class="mt-2 w-full rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">{{ old('social_history') }}</textarea>
                </div>

            </div>
        </section>

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <a href="{{ route('provider.patients.index') }}"
               class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-6 py-3 font-semibold text-slate-700 hover:bg-slate-50">
                Cancel
            </a>

            <button type="submit"
                    class="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-6 py-3 font-bold text-white hover:bg-indigo-700">
                Create Patient
            </button>
        </div>

    </form>
</div>
@endsection
