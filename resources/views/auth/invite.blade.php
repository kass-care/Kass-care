<x-guest-layout>
    <h2 style="font-family:'Bricolage Grotesque',sans-serif;font-size:28px;margin:0 0 6px;color:var(--kc-ink)">Welcome, {{ $user->name }}</h2>
    <p class="kc-hint" style="margin:0 0 20px">{{ $user->facility?->name ?? 'Your care team' }} added you to KassCare. Choose a password to finish setting up your account for <b>{{ $user->email }}</b>.</p>

    <form method="POST" action="{{ $action }}">
        @csrf
        <div class="kc-field">
            <label for="password">New password</label>
            <input id="password" class="kc-input" type="password" name="password" required minlength="8" autocomplete="new-password" autofocus>
            <p class="kc-hint">At least 8 characters.</p>
            @error('password')<p class="kc-field-error">{{ $message }}</p>@enderror
        </div>
        <div class="kc-field">
            <label for="password_confirmation">Type it again</label>
            <input id="password_confirmation" class="kc-input" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password">
        </div>
        <button type="submit" class="kc-btn kc-btn--primary kc-btn--block">Set password and sign in</button>
        <p class="kc-hint" style="margin-top:14px">By continuing you agree to the <a href="{{ route('terms') }}" target="_blank">Terms</a> and <a href="{{ route('privacy') }}" target="_blank">Privacy Policy</a>.</p>
    </form>
</x-guest-layout>
