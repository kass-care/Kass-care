{{-- Auto log-out timer (added to every signed-in page by EnforceIdleTimeout). --}}
<div id="kc-idle-timer" hidden role="alertdialog" aria-modal="true" aria-labelledby="kc-idle-title"
     style="position:fixed;inset:0;z-index:2147483000;background:rgba(15,46,51,.55);display:flex;align-items:center;justify-content:center;padding:16px;font-family:system-ui,sans-serif">
    <div style="background:#fff;color:#0f2e33;max-width:420px;width:100%;border-radius:16px;padding:24px;box-shadow:0 20px 60px rgba(0,0,0,.3)">
        <h2 id="kc-idle-title" style="margin:0 0 8px;font-size:20px">Are you still there?</h2>
        <p style="margin:0 0 18px;font-size:15px;line-height:1.5">For patient privacy you will be signed out in <strong id="kc-idle-count">60</strong> seconds.</p>
        <div style="display:flex;gap:10px;flex-wrap:wrap">
            <button type="button" id="kc-idle-stay" style="flex:1;min-height:44px;border:0;border-radius:10px;background:#0e7c6b;color:#fff;font-weight:700;font-size:15px;cursor:pointer">Stay signed in</button>
            <button type="button" id="kc-idle-leave" style="flex:1;min-height:44px;border:1px solid #dce6e3;border-radius:10px;background:#fff;color:#0f2e33;font-weight:700;font-size:15px;cursor:pointer">Sign out now</button>
        </div>
    </div>
</div>
<form id="kc-idle-logout" method="POST" action="{{ route('logout') }}" hidden>
    <input type="hidden" name="_token" value="{{ csrf_token() }}">
</form>
<script>
(function () {
    var idleMs = {{ (int) $idleMinutes }} * 60 * 1000;
    var warnMs = Math.max(idleMs - 60000, 30000);
    var key = 'kc_last_activity';
    var box = document.getElementById('kc-idle-timer');
    var count = document.getElementById('kc-idle-count');
    var mem = Date.now();

    function getLast() {
        try { return parseInt(localStorage.getItem(key) || '0', 10) || mem; } catch (e) { return mem; }
    }
    function touch() {
        mem = Date.now();
        try { localStorage.setItem(key, String(mem)); } catch (e) {}
    }
    function signOut() {
        try { localStorage.removeItem(key); } catch (e) {}
        document.body.style.visibility = 'hidden'; // clear patient details from the screen
        document.getElementById('kc-idle-logout').submit();
    }

    var lastEvent = 0;
    ['mousedown', 'keydown', 'touchstart', 'scroll'].forEach(function (ev) {
        window.addEventListener(ev, function () {
            if (!box.hidden) return; // while warning, only the buttons count
            var now = Date.now();
            if (now - lastEvent > 5000) { lastEvent = now; touch(); }
        }, { passive: true });
    });

    // Heartbeat: tell the server about real activity (typing a long note
    // sends no requests), at most once a minute.
    var lastPing = Date.now();
    function ping() {
        lastPing = Date.now();
        fetch('{{ route('security.idle-ping') }}', { method: 'POST', credentials: 'same-origin',
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' } }).catch(function () {});
    }

    document.getElementById('kc-idle-stay').addEventListener('click', function () {
        touch();
        box.hidden = true;
        box.style.display = 'none';
        ping();
    });
    document.getElementById('kc-idle-leave').addEventListener('click', signOut);

    touch();
    setInterval(function () {
        var last = getLast();
        if (last > lastPing && Date.now() - lastPing >= 60000) { ping(); }
        var quiet = Date.now() - last;
        if (quiet >= idleMs) { signOut(); return; }
        if (quiet >= warnMs) {
            box.hidden = false;
            box.style.display = 'flex';
            count.textContent = Math.max(0, Math.ceil((idleMs - quiet) / 1000));
        } else if (!box.hidden) {
            box.hidden = true;
            box.style.display = 'none';
        }
    }, 1000);
    box.style.display = 'none';
})();
</script>
