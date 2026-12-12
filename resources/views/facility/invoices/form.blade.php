@extends('layouts.app')

@section('content')
@php
    $items = old('items', array_map(fn ($it) => ['description' => $it['description'], 'qty' => $it['qty'], 'amount' => number_format(($it['unit_cents'] ?? 0) / 100, 2, '.', '')], $invoice->items ?? []));
    while (count($items) < 3) { $items[] = ['description' => '', 'qty' => 1, 'amount' => '']; }
    $familyJson = $family->map(fn ($u) => ['name' => $u->name, 'email' => $u->email]);
@endphp
<div class="kc-page">
    <div class="kc-page-head">
        <div>
            <h1>{{ $invoice->exists ? 'Edit invoice ' . $invoice->number : 'New invoice' }}</h1>
            <p class="kc-hint">It is saved as a draft first. You can check it before sending it to the family.</p>
        </div>
        <a class="kc-btn kc-btn--ghost" href="{{ $invoice->exists ? route('facility.invoices.show', $invoice) : route('facility.invoices.index') }}">Cancel</a>
    </div>

    @if($errors->any())<div class="kc-flash kc-flash--err" role="alert" style="margin-bottom:14px">{{ $errors->first() }}</div>@endif

    <form method="POST" action="{{ $invoice->exists ? route('facility.invoices.update', $invoice) : route('facility.invoices.store') }}" class="kc-card" style="padding:20px">
        @csrf
        @if($invoice->exists) @method('PUT') @endif

        <div class="kc-form-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:14px">
            <div class="kc-field">
                <label for="client_id">Resident</label>
                <select id="client_id" name="client_id" class="kc-input" required>
                    <option value="">Choose…</option>
                    @foreach($residents as $r)
                        <option value="{{ $r->id }}" @selected((int) old('client_id', $invoice->client_id) === $r->id)>{{ $r->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="kc-field">
                <label for="bill_to_name">Bill to (name)</label>
                <input id="bill_to_name" name="bill_to_name" class="kc-input" required maxlength="120" value="{{ old('bill_to_name', $invoice->bill_to_name) }}" placeholder="Family member or representative">
            </div>
            <div class="kc-field">
                <label for="bill_to_email">Their email</label>
                <input id="bill_to_email" type="email" name="bill_to_email" class="kc-input" maxlength="190" value="{{ old('bill_to_email', $invoice->bill_to_email) }}">
            </div>
            <div class="kc-field"><label for="issue_date">Invoice date</label><input id="issue_date" type="date" name="issue_date" class="kc-input" required value="{{ old('issue_date', $invoice->issue_date?->toDateString()) }}"></div>
            <div class="kc-field"><label for="due_date">Due date</label><input id="due_date" type="date" name="due_date" class="kc-input" value="{{ old('due_date', $invoice->due_date?->toDateString()) }}"></div>
            <div class="kc-field">
                <label>Care period</label>
                <div style="display:flex;gap:6px;align-items:center">
                    <input type="date" name="period_start" class="kc-input" aria-label="Period starts" value="{{ old('period_start', $invoice->period_start?->toDateString()) }}">
                    <span>to</span>
                    <input type="date" name="period_end" class="kc-input" aria-label="Period ends" value="{{ old('period_end', $invoice->period_end?->toDateString()) }}">
                </div>
            </div>
        </div>

        <h2 style="font-size:18px;margin:22px 0 8px">What you are charging for</h2>
        <p class="kc-hint" style="margin-top:0">For a discount or credit, use a minus price, like -100. Empty lines are skipped.</p>
        <div class="kc-table-wrap">
            <table class="kc-table" id="lines">
                <thead><tr><th>Description</th><th style="width:100px">Qty</th><th style="width:150px">Price ($)</th></tr></thead>
                <tbody>
                @foreach($items as $n => $it)
                    <tr>
                        <td><input class="kc-input" style="width:100%" name="items[{{ $n }}][description]" value="{{ $it['description'] }}" maxlength="200" aria-label="Description, line {{ $n + 1 }}" placeholder="{{ $n === 0 ? 'Room, board and care' : ($n === 1 ? 'Extra care hours, incontinence supplies…' : '') }}"></td>
                        <td><input class="kc-input" style="width:100%" type="number" step="0.25" min="0" name="items[{{ $n }}][qty]" value="{{ $it['qty'] }}" aria-label="Quantity, line {{ $n + 1 }}"></td>
                        <td><input class="kc-input kc-money" style="width:100%" type="number" step="0.01" name="items[{{ $n }}][amount]" value="{{ $it['amount'] }}" aria-label="Price, line {{ $n + 1 }}"></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <button type="button" class="kc-btn kc-btn--ghost kc-btn--sm" id="addLine" style="margin-top:8px">+ Add a line</button>
        <p style="text-align:right;font-size:20px;font-weight:800;margin:12px 0 0">Total: <span id="total" class="kc-money">$0.00</span></p>

        <div class="kc-field" style="margin-top:14px">
            <label for="notes">Note to the family (optional)</label>
            <textarea id="notes" name="notes" class="kc-input" rows="3" maxlength="2000" placeholder="For example: checks payable to {{ $facility->name }}">{{ old('notes', $invoice->notes) }}</textarea>
        </div>

        <div style="display:flex;gap:10px;margin-top:16px"><button class="kc-btn kc-btn--primary" type="submit">Save invoice</button></div>
    </form>
</div>
<script>
(function () {
    const family = @json($familyJson);
    const sel = document.getElementById('client_id'), nm = document.getElementById('bill_to_name'), em = document.getElementById('bill_to_email');
    sel.addEventListener('change', function () {
        const f = family[this.value];
        if (f && !nm.value) nm.value = f.name || '';
        if (f && !em.value) em.value = f.email || '';
    });
    const body = document.querySelector('#lines tbody'), total = document.getElementById('total');
    function sum() {
        let t = 0;
        body.querySelectorAll('tr').forEach(function (tr) {
            const i = tr.querySelectorAll('input');
            if (i[0].value.trim()) t += (parseFloat(i[1].value) || 1) * (parseFloat(i[2].value) || 0);
        });
        total.textContent = (t < 0 ? '-$' : '$') + Math.abs(t).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    }
    body.addEventListener('input', sum);
    document.getElementById('addLine').addEventListener('click', function () {
        const n = body.querySelectorAll('tr').length;
        if (n >= 30) return;
        const tr = body.querySelector('tr').cloneNode(true);
        tr.querySelectorAll('input').forEach(function (i) {
            i.name = i.name.replace(/\[\d+\]/, '[' + n + ']');
            i.value = i.type === 'number' && i.step === '0.25' ? '1' : '';
            i.placeholder = '';
        });
        body.appendChild(tr);
    });
    sum();
})();
</script>
@endsection
