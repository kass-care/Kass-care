{{-- Language picker: saves the person's language and reloads the page. --}}
<form method="POST" action="{{ route('language.update') }}" style="display:inline-flex;align-items:center;gap:8px;margin:0">
    @csrf
    <label for="kc-lang" style="font-size:14px;color:var(--kc-muted)">🌐 {{ __('Language') }}</label>
    <select id="kc-lang" name="locale" class="kc-input" style="width:auto;min-height:38px;padding:4px 10px" onchange="this.form.submit()">
        @foreach(config('languages') as $code => $name)
            <option value="{{ $code }}" @selected(app()->getLocale() === $code)>{{ $name }}</option>
        @endforeach
    </select>
    <noscript><button class="kc-btn kc-btn--ghost kc-btn--sm" type="submit">OK</button></noscript>
</form>
