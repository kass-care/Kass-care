<x-guest-layout>
    <a href="{{ url('/') }}" class="kc-brand">
        <span class="kc-brand-mark"><x-kc-icon name="pulse" style="color:#fff" /></span>
        <span class="kc-brand-name">KASS<span style="color:var(--kc-teal)">Care</span></span>
    </a>

    <h2>Check your email</h2>
    <p>We sent a 6-digit sign-in code to <strong>{{ $email }}</strong>. It protects your patients' information.</p>

    @if (session('status'))
        <div class="kc-flash kc-flash--ok" role="status" style="margin-bottom:16px">{{ session('status') }}</div>
    @endif
    @if ($sendError)
        <div class="kc-flash kc-flash--err" role="alert" style="margin-bottom:16px">{{ $sendError }}</div>
    @endif

    <form method="POST" action="{{ route('two-factor.verify') }}">
        @csrf

        <div class="kc-field">
            <label for="code">Sign-in code</label>
            <input id="code" class="kc-input" type="text" name="code" required autofocus
                   inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code"
                   style="font-size:24px;letter-spacing:.4em;text-align:center">
            @error('code')<p class="kc-field-error">{{ $message }}</p>@enderror
        </div>

        <div class="kc-row">
            <label for="remember_device" class="kc-check">
                <input id="remember_device" type="checkbox" name="remember_device" value="1">
                <span>Trust this device for {{ $rememberDays }} days</span>
            </label>
        </div>

        <button type="submit" class="kc-btn kc-btn--primary kc-btn--block">Continue</button>
    </form>

    <form method="POST" action="{{ route('two-factor.resend') }}" style="margin-top:12px">
        @csrf
        <button type="submit" class="kc-btn kc-btn--ghost kc-btn--block">Send a new code</button>
    </form>

    <form method="POST" action="{{ route('logout') }}" style="margin-top:12px;text-align:center">
        @csrf
        <button type="submit" style="background:none;border:0;color:inherit;text-decoration:underline;cursor:pointer">Use a different account</button>
    </form>

    <p class="kc-auth-alt">Only tick "Trust this device" on your own phone or computer, never on a shared one.</p>
</x-guest-layout>
