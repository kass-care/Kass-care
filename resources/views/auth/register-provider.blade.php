<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Provider | KASSCare</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="min-h-screen bg-slate-950 text-white">

<div class="min-h-screen flex items-center justify-center px-4 py-10">
    <div class="w-full max-w-5xl grid grid-cols-1 lg:grid-cols-2 overflow-hidden rounded-3xl shadow-2xl border border-white/10">

        {{-- LEFT --}}
        <div class="bg-gradient-to-tr from-indigo-950 via-purple-950 to-slate-950 p-10">
            <p class="text-xs uppercase tracking-[0.35em] text-indigo-300 font-bold">
                KASS CARE PROVIDER
            </p>

            <h1 class="mt-4 text-4xl font-black leading-tight">
                Join as a Provider
            </h1>

            <p class="mt-5 text-sm text-slate-300 leading-7">
                Manage multiple facilities, reduce paperwork, and access intelligent
                clinical workflows designed for modern providers.
            </p>
               <div class="mt-6 rounded-2xl border border-emerald-300 bg-emerald-50 px-5 py-4 shadow-sm">
    <p class="text-lg font-black text-emerald-800">
        🚀 Provider Plan Activation
    </p>

    <p class="mt-1 text-sm font-semibold text-emerald-700">
        Choose your provider plan and activate access to KassCare clinical workflows, documentation, messaging, and facility operations.
    </p>
</div>

            <div class="mt-8 space-y-4">
                <div class="rounded-2xl bg-white/5 border border-white/10 p-4">
                    <h3 class="text-lg font-bold text-white">What you get</h3>
                    {{-- Shows the list for the plan picked on the right (from config/plans.php) --}}
                    <p id="plan-features-empty" class="mt-3 text-sm text-slate-300">
                        Pick Provider Solo or Provider Pro to see what is included.
                    </p>
                    @foreach (['provider_solo', 'provider_pro'] as $planKey)
                        <div data-plan-features="{{ $planKey }}" class="hidden mt-3">
                            <p class="text-sm font-semibold text-white">
                                {{ config("plans.$planKey.name") }} — {{ config("plans.$planKey.price_label") }}
                            </p>
                            <ul class="mt-2 space-y-2 text-sm text-slate-300">
                                @foreach (config("plans.$planKey.features", []) as $feature)
                                    <li>• {{ $feature }}</li>
                                @endforeach
                                <li>• 30-day free trial</li>
                            </ul>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- RIGHT --}}
        <div class="bg-slate-900 p-8">
            <h2 class="text-2xl font-black mb-6">Provider Registration</h2>

            @if ($errors->any())
                <div class="mb-4 rounded-2xl border border-red-300/20 bg-red-500/10 px-4 py-3 text-sm text-red-100">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('register-provider.store') }}" class="space-y-4">
                @csrf
                @include('partials.spam-guard')


                <input
                    type="text"
                    name="name"
                    placeholder="Full Name"
                    class="w-full rounded-2xl border border-slate-700 bg-slate-800 px-4 py-3"
                    required
                >

                <input
                    type="email"
                    name="email"
                    placeholder="Email"
                    class="w-full rounded-2xl border border-slate-700 bg-slate-800 px-4 py-3"
                    required
                >

                {{-- PROVIDER ONLY PLANS --}}
                <select name="plan"
                        class="w-full rounded-2xl border border-slate-700 bg-slate-800 px-4 py-3"
                        required>
                    <option value="">Select Provider Plan</option>
                    <option value="provider_solo" @selected(old('plan', request('plan')) === 'provider_solo')>Provider Solo — $99/month</option>
                    <option value="provider_pro" @selected(old('plan', request('plan')) === 'provider_pro')>Provider Pro — $199/month</option>
                </select>

                <input
                    type="password"
                    name="password"
                    placeholder="Password"
                    class="w-full rounded-2xl border border-slate-700 bg-slate-800 px-4 py-3"
                    required
                >

                <input
                    type="password"
                    name="password_confirmation"
                    placeholder="Confirm Password"
                    class="w-full rounded-2xl border border-slate-700 bg-slate-800 px-4 py-3"
                    required
                >
                 <div class="rounded-2xl border border-indigo-400/20 bg-indigo-500/10 p-4">
    <label class="flex items-start gap-3 text-sm text-slate-200 leading-6">
        <input
            type="checkbox"
            name="accept_terms"
            value="1"
            required
            class="mt-1 rounded border-slate-600 bg-slate-800 text-indigo-500 focus:ring-indigo-500"
        >

        <span>
            I have read, understood, and agree to the
            <a href="{{ url('/terms') }}" target="_blank" class="font-bold text-indigo-300 underline">
                Terms & Conditions
            </a>
            and <a href="{{ route('privacy') }}" target="_blank" class="font-bold text-indigo-300 underline">Privacy Policy</a> of KassCare and KASS MTV USA LLC. I understand that I will be asked to accept the <a href="{{ route('legal.baa') }}" target="_blank" class="font-bold text-indigo-300 underline">Business Associate Agreement</a> before adding patients. I understand that KassCare is a healthcare operations platform and that I am responsible for lawful clinical use, protecting patient/client data, account security, accurate documentation, billing compliance, and professional use of the platform. I also understand that my 30-day provider trial may convert to a paid subscription and that access may be suspended or terminated for non-payment, misuse, fraud, abuse, or violation of these terms.
        </span>
    </label>

    @error('accept_terms')
        <p class="mt-2 text-sm text-red-300">{{ $message }}</p>
    @enderror
</div>

                <button
                    type="submit"
                    class="w-full rounded-2xl bg-indigo-600 py-3.5 font-bold hover:bg-indigo-700"
                >
                    Register Provider & Continue
                </button>
            </form>
        </div>

    </div>
</div>

<script>
    // Swap the "What you get" list when the provider changes plan.
    (function () {
        var select = document.querySelector('select[name="plan"]');
        if (!select) return;
        function show() {
            var chosen = select.value;
            document.querySelectorAll('[data-plan-features]').forEach(function (box) {
                box.classList.toggle('hidden', box.getAttribute('data-plan-features') !== chosen);
            });
            document.getElementById('plan-features-empty').classList.toggle('hidden', chosen !== '');
        }
        select.addEventListener('change', show);
        show();
    })();
</script>
</body>
</html>
