<form method="GET" class="kc-card no-print" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;padding:16px 20px;margin-bottom:16px">
    <div class="kc-field" style="margin:0"><label for="from">From</label><input id="from" type="date" name="from" class="kc-input" value="{{ $from->toDateString() }}"></div>
    <div class="kc-field" style="margin:0"><label for="to">To</label><input id="to" type="date" name="to" class="kc-input" value="{{ $to->toDateString() }}"></div>
    <button class="kc-btn kc-btn--ghost" type="submit">Show</button>
    <a class="kc-btn kc-btn--primary" href="{{ request()->fullUrlWithQuery(['format' => 'csv', 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}">Download spreadsheet (CSV)</a>
</form>
