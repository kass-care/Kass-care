@php $c = $cycle ?? null; $d = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->format('Y-m-d') : ''; @endphp
<div class="kc-form">
    <div class="kc-form-grid" style="grid-template-columns:1fr 1fr">
        <div class="kc-field">
            <label for="facility_id">Facility</label>
            <select id="facility_id" name="facility_id" class="kc-input" required>
                <option value="">Choose…</option>
                @foreach($facilities as $f)
                    <option value="{{ $f->id }}" @selected((string) old('facility_id', $c->facility_id ?? (count($facilities) === 1 ? $f->id : '')) === (string) $f->id)>{{ $f->name }}</option>
                @endforeach
            </select>
            @error('facility_id')<p class="kc-field-error">{{ $message }}</p>@enderror
        </div>
        <div class="kc-field">
            <label for="provider_id">Provider</label>
            <select id="provider_id" name="provider_id" class="kc-input">
                <option value="">Not assigned yet</option>
                @foreach($providers as $p)
                    <option value="{{ $p->id }}" @selected((string) old('provider_id', $c->provider_id ?? (auth()->user()->role === 'provider' ? auth()->id() : '')) === (string) $p->id)>{{ $p->name }}</option>
                @endforeach
            </select>
            @error('provider_id')<p class="kc-field-error">{{ $message }}</p>@enderror
        </div>
        <div class="kc-field">
            <label for="review_interval_days">Visit every (days)</label>
            <input id="review_interval_days" name="review_interval_days" type="number" min="1" max="365" class="kc-input" required value="{{ old('review_interval_days', $c->review_interval_days ?? 60) }}">
            <p class="kc-hint">Most adult family homes use 60 days.</p>
            @error('review_interval_days')<p class="kc-field-error">{{ $message }}</p>@enderror
        </div>
        <div class="kc-field">
            <label for="priority">Priority</label>
            <select id="priority" name="priority" class="kc-input">
                @foreach(['normal' => 'Normal', 'high' => 'High', 'urgent' => 'Urgent'] as $v => $l)
                    <option value="{{ $v }}" @selected(old('priority', $c->priority ?? 'normal') === $v)>{{ $l }}</option>
                @endforeach
            </select>
        </div>
        <div class="kc-field">
            <label for="last_completed_at">Last round done on</label>
            <input id="last_completed_at" name="last_completed_at" type="date" class="kc-input" value="{{ old('last_completed_at', $d($c->last_completed_at ?? null)) }}">
            <p class="kc-hint">The next due date is worked out from this.</p>
        </div>
        <div class="kc-field">
            <label for="scheduled_for">Next round booked for</label>
            <input id="scheduled_for" name="scheduled_for" type="date" class="kc-input" value="{{ old('scheduled_for', $d($c->scheduled_for ?? null)) }}">
        </div>
        @isset($cycle)
            <div class="kc-field">
                <label for="completed_for_cycle_at">This round completed on</label>
                <input id="completed_for_cycle_at" name="completed_for_cycle_at" type="date" class="kc-input" value="{{ old('completed_for_cycle_at', $d($c->completed_for_cycle_at ?? null)) }}">
            </div>
            <div class="kc-field">
                <label for="status">Status</label>
                <select id="status" name="status" class="kc-input">
                    @foreach(['active' => 'Active', 'paused' => 'Paused', 'completed' => 'Completed'] as $v => $l)
                        <option value="{{ $v }}" @selected(old('status', $c->status ?? 'active') === $v)>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
        @endisset
    </div>
    <div class="kc-field">
        <label for="notes">Notes</label>
        <textarea id="notes" name="notes" rows="3" class="kc-input">{{ old('notes', $c->notes ?? '') }}</textarea>
    </div>
</div>
