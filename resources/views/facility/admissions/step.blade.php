@extends('layouts.app')

@section('content')
@php
    $isNew = ! $client->exists;
    $p = $profile;
    $sel = function (string $name, string $list, $value, string $placeholder = 'Choose…') {
        $h = '<select id="f-' . $name . '" name="' . $name . '" class="kc-input"><option value="">' . e($placeholder) . '</option>';
        foreach (config("admission.{$list}") as $k => $label) {
            $h .= '<option value="' . e($k) . '"' . ((string) old($name, $value) === (string) $k ? ' selected' : '') . '>' . e($label) . '</option>';
        }
        return $h . '</select>';
    };
    $action = $isNew ? route('facility.admissions.store') : route('facility.admissions.save', [$client->id, $step]);
    $grid = 'display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px';
@endphp
<div class="kc-page">
    <div class="kc-page-head">
        <div>
            <h1>{{ $isNew ? 'Admit a new resident' : 'Admission · ' . $client->name }}</h1>
            <p class="kc-hint">Step {{ $step }} of 6: {{ \App\Support\Admission::STEPS[$step] }}. You can save and come back any time.</p>
        </div>
        <a class="kc-btn kc-btn--ghost" href="{{ route('facility.admissions.index') }}">All admissions</a>
    </div>

    {{-- Steps --}}
    <nav aria-label="Admission steps" style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:16px">
        @foreach(\App\Support\Admission::STEPS as $n => $label)
            @if($isNew)
                <span class="kc-pill kc-pill--{{ $n === $step ? 'scheduled' : 'none' }}">{{ $n }}. {{ $label }}</span>
            @else
                <a href="{{ route('facility.admissions.step', [$client->id, $n]) }}" class="kc-pill kc-pill--{{ $n === $step ? 'scheduled' : 'none' }}" @if($n === $step) aria-current="step" @endif style="text-decoration:none">{{ $n }}. {{ $label }}</a>
            @endif
        @endforeach
    </nav>

    @if($errors->any())<div class="kc-flash kc-flash--err" role="alert" style="margin-bottom:14px">{{ $errors->first() }}</div>@endif

    <div class="kc-grid kc-grid--2-1">
        <div>
        @if($step !== 5 && $step !== 6)
        <form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="kc-card" style="padding:20px">
            @csrf
        @endif

        @switch($step)
            @case(1)
                <h2 style="font-size:18px;margin-top:0">Who is moving in</h2>
                <div style="{{ $grid }}">
                    <div class="kc-field"><label for="f-name">Full legal name *</label><input id="f-name" name="name" class="kc-input" required maxlength="255" value="{{ old('name', $client->name) }}"></div>
                    <div class="kc-field"><label for="f-preferred">Preferred name</label><input id="f-preferred" name="preferred_name" class="kc-input" maxlength="80" value="{{ old('preferred_name', $p->preferred_name) }}" placeholder="What they like to be called"></div>
                    <div class="kc-field"><label for="f-dob">Date of birth *</label><input id="f-dob" type="date" name="date_of_birth" class="kc-input" required value="{{ old('date_of_birth', optional($client->date_of_birth ? \Illuminate\Support\Carbon::parse($client->date_of_birth) : null)?->toDateString()) }}"></div>
                    <div class="kc-field"><label for="f-gender">Gender</label><input id="f-gender" name="gender" class="kc-input" maxlength="50" value="{{ old('gender', $client->gender) }}"></div>
                    <div class="kc-field"><label for="f-room">Room</label><input id="f-room" name="room" class="kc-input" maxlength="100" value="{{ old('room', $client->room) }}"></div>
                    <div class="kc-field"><label for="f-lang">Language they speak</label><input id="f-lang" name="language" class="kc-input" maxlength="60" value="{{ old('language', $p->language) }}" placeholder="English"></div>
                    <div class="kc-field"><label for="f-photo">Photo (for safe medicine passes)</label><input id="f-photo" type="file" name="photo" accept="image/*" class="kc-input">@if($client->photo)<span class="kc-hint">A photo is on file.</span>@endif</div>
                </div>
                <h2 style="font-size:18px">Move-in</h2>
                <div style="{{ $grid }}">
                    <div class="kc-field"><label for="f-adm">Move-in date *</label><input id="f-adm" type="date" name="admitted_at" class="kc-input" required value="{{ old('admitted_at', $p->admitted_at?->toDateString() ?? now(config('app.local_timezone'))->toDateString()) }}"></div>
                    <div class="kc-field"><label for="f-admitted_from">Coming from</label>{!! $sel('admitted_from', 'admitted_from', $p->admitted_from) !!}</div>
                    <div class="kc-field"><label for="f-from-note">Details</label><input id="f-from-note" name="admitted_from_note" class="kc-input" maxlength="200" value="{{ old('admitted_from_note', $p->admitted_from_note) }}" placeholder="e.g. PeaceHealth Southwest, discharged 12/10"></div>
                </div>
                <h2 style="font-size:18px">Health and doctors</h2>
                <div class="kc-field"><label for="f-dx">Main diagnoses</label><textarea id="f-dx" name="diagnosis" class="kc-input" rows="2" maxlength="1000" placeholder="e.g. Type 2 diabetes, dementia, high blood pressure">{{ old('diagnosis', $client->diagnosis) }}</textarea></div>
                <div style="{{ $grid }}">
                    <div class="kc-field"><label for="f-pcp">Primary care provider</label><input id="f-pcp" name="primary_care_provider" class="kc-input" value="{{ old('primary_care_provider', $client->primary_care_provider) }}"></div>
                    <div class="kc-field"><label for="f-psy">Psychiatrist</label><input id="f-psy" name="psychiatrist" class="kc-input" value="{{ old('psychiatrist', $client->psychiatrist) }}"></div>
                    <div class="kc-field"><label for="f-card">Other specialist</label><input id="f-card" name="cardiologist" class="kc-input" value="{{ old('cardiologist', $client->cardiologist) }}"></div>
                    <div class="kc-field"><label for="f-pharm">Pharmacy</label><input id="f-pharm" name="pharmacy" class="kc-input" value="{{ old('pharmacy', $client->pharmacy) }}"></div>
                </div>
                @break

            @case(2)
                <h2 style="font-size:18px;margin-top:0">If there is an emergency</h2>
                <div style="{{ $grid }}">
                    <div class="kc-field"><label for="f-code_status">Code status *</label>{!! $sel('code_status', 'code_status', $p->code_status) !!}</div>
                    <div class="kc-field" style="align-self:end"><label style="display:flex;gap:8px;align-items:center"><input type="hidden" name="polst_on_file" value="0"><input type="checkbox" name="polst_on_file" value="1" @checked(old('polst_on_file', $p->polst_on_file))> POLST form is on file in the home</label></div>
                </div>
                <div class="kc-field"><label for="f-ad">Advance directive / end-of-life wishes</label><textarea id="f-ad" name="advance_directive" class="kc-input" rows="2" maxlength="2000">{{ old('advance_directive', $p->advance_directive) }}</textarea></div>

                <h2 style="font-size:18px">Who makes decisions</h2>
                <div style="{{ $grid }}">
                    <div class="kc-field"><label for="f-legal_type">Type</label>{!! $sel('legal_type', 'legal_types', $p->legal_type) !!}</div>
                    <div class="kc-field"><label for="f-legal-name">Name</label><input id="f-legal-name" name="legal_name" class="kc-input" maxlength="120" value="{{ old('legal_name', $p->legal_name) }}"></div>
                    <div class="kc-field"><label for="f-legal-phone">Phone</label><input id="f-legal-phone" name="legal_phone" class="kc-input" maxlength="40" value="{{ old('legal_phone', $p->legal_phone) }}"></div>
                </div>

                <h2 style="font-size:18px">Emergency contacts (up to 3)</h2>
                @php $contacts = old('contacts', array_pad($p->contactList(), 3, [])); @endphp
                @for($i = 0; $i < 3; $i++)
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;margin-bottom:8px">
                        <input name="contacts[{{ $i }}][name]" class="kc-input" maxlength="120" placeholder="Name" aria-label="Contact {{ $i + 1 }} name" value="{{ $contacts[$i]['name'] ?? '' }}">
                        <input name="contacts[{{ $i }}][relationship]" class="kc-input" maxlength="60" placeholder="Relationship" aria-label="Contact {{ $i + 1 }} relationship" value="{{ $contacts[$i]['relationship'] ?? '' }}">
                        <input name="contacts[{{ $i }}][phone]" class="kc-input" maxlength="40" placeholder="Phone" aria-label="Contact {{ $i + 1 }} phone" value="{{ $contacts[$i]['phone'] ?? '' }}">
                        <input type="email" name="contacts[{{ $i }}][email]" class="kc-input" maxlength="190" placeholder="Email" aria-label="Contact {{ $i + 1 }} email" value="{{ $contacts[$i]['email'] ?? '' }}">
                    </div>
                @endfor

                <h2 style="font-size:18px">Insurance</h2>
                <div style="{{ $grid }}">
                    <div class="kc-field"><label for="f-mcd">Medicaid (ProviderOne) ID</label><input id="f-mcd" name="medicaid_id" class="kc-input" maxlength="40" value="{{ old('medicaid_id', $p->medicaid_id) }}"></div>
                    <div class="kc-field"><label for="f-mcr">Medicare number</label><input id="f-mcr" name="medicare_id" class="kc-input" maxlength="40" value="{{ old('medicare_id', $p->medicare_id) }}"></div>
                    <div class="kc-field"><label for="f-ins">Other insurance</label><input id="f-ins" name="insurance_name" class="kc-input" maxlength="120" value="{{ old('insurance_name', $p->insurance_name) }}"></div>
                    <div class="kc-field"><label for="f-insid">Member ID</label><input id="f-insid" name="insurance_member_id" class="kc-input" maxlength="60" value="{{ old('insurance_member_id', $p->insurance_member_id) }}"></div>
                </div>
                @break

            @case(3)
                <h2 style="font-size:18px;margin-top:0">Eating</h2>
                <div style="{{ $grid }}">
                    <div class="kc-field"><label for="f-diet">Diet</label>{!! $sel('diet', 'diet', $p->diet) !!}</div>
                    <div class="kc-field"><label for="f-texture">Food texture</label>{!! $sel('texture', 'texture', $p->texture) !!}</div>
                    <div class="kc-field"><label for="f-liquids">Liquids</label>{!! $sel('liquids', 'liquids', $p->liquids) !!}</div>
                </div>
                <div class="kc-field"><label for="f-dn">Diet notes</label><input id="f-dn" name="diet_notes" class="kc-input" maxlength="300" value="{{ old('diet_notes', $p->diet_notes) }}" placeholder="Likes, dislikes, cultural or religious food needs"></div>
                <h2 style="font-size:18px">Moving and safety</h2>
                <div style="{{ $grid }}">
                    <div class="kc-field"><label for="f-mobility">Walking</label>{!! $sel('mobility', 'mobility', $p->mobility) !!}</div>
                    <div class="kc-field"><label for="f-transfer">Transfers</label>{!! $sel('transfer', 'transfer', $p->transfer) !!}</div>
                    <div class="kc-field"><label for="f-fall_risk">Fall risk</label>{!! $sel('fall_risk', 'fall_risk', $p->fall_risk) !!}</div>
                    <div class="kc-field" style="align-self:end"><label style="display:flex;gap:8px;align-items:center"><input type="hidden" name="elopement_risk" value="0"><input type="checkbox" name="elopement_risk" value="1" @checked(old('elopement_risk', $p->elopement_risk))> Wanders or may leave the home</label></div>
                </div>
                <h2 style="font-size:18px">Mind, body and senses</h2>
                <div style="{{ $grid }}">
                    <div class="kc-field"><label for="f-cognition">Memory</label>{!! $sel('cognition', 'cognition', $p->cognition) !!}</div>
                    <div class="kc-field"><label for="f-continence">Continence</label>{!! $sel('continence', 'continence', $p->continence) !!}</div>
                    <div class="kc-field"><label for="f-aids">Glasses, hearing aids, dentures</label><input id="f-aids" name="aids" class="kc-input" maxlength="200" value="{{ old('aids', $p->aids) }}"></div>
                </div>
                <div class="kc-field"><label for="f-beh">Behaviours and what helps</label><textarea id="f-beh" name="behaviors" class="kc-input" rows="2" maxlength="2000" placeholder="e.g. Anxious in the evening; calms with gospel music">{{ old('behaviors', $p->behaviors) }}</textarea></div>
                <div class="kc-field"><label for="f-si">Most important instructions for staff</label><textarea id="f-si" name="special_instructions" class="kc-input" rows="2" maxlength="2000">{{ old('special_instructions', $p->special_instructions) }}</textarea></div>
                @break

            @case(4)
                <h2 style="font-size:18px;margin-top:0">Allergies</h2>
                <div class="kc-field"><label for="f-all">Allergies (write "No known allergies" if none)</label><input id="f-all" name="allergies" class="kc-input" maxlength="1000" value="{{ old('allergies', $client->allergies) }}"></div>
                <h2 style="font-size:18px">Medicines on file</h2>
                @forelse($meds as $m)
                    <div style="padding:8px 0;border-top:1px solid var(--kc-line)"><b>{{ $m->medication_name }}</b> {{ $m->dose }} · {{ $m->frequency }}
                        <span class="kc-list-sub">{{ implode(', ', (array) (json_decode((string) $m->emar_times, true) ?: [])) }}</span></div>
                @empty
                    <p class="kc-hint">No medicines added yet.</p>
                @endforelse
                <p style="margin:10px 0"><a class="kc-btn kc-btn--ghost kc-btn--sm" href="{{ route('medications.create', $client->id) }}">+ Add a medicine</a></p>
                <div class="kc-callout" style="margin-top:12px">
                    <p style="margin:0 0 8px"><b style="color:#fff">Medicine check (reconciliation)</b><br>Compare this list with the doctor's orders and the hospital discharge list before the first dose.</p>
                    <label style="display:flex;gap:8px;align-items:center;color:#fff"><input type="hidden" name="reconciled" value="0"><input type="checkbox" name="reconciled" value="1" @checked($p->meds_reconciled_at)> I checked every medicine against the doctor's orders</label>
                    @if($p->meds_reconciled_at)<p class="kc-hint" style="color:#cfe9e2;margin:6px 0 0">Checked {{ $p->meds_reconciled_at->timezone(config('app.local_timezone'))->format('M j, Y g:i A') }}</p>@endif
                    <input name="meds_reconcile_note" class="kc-input" maxlength="500" style="margin-top:8px;width:100%" value="{{ old('meds_reconcile_note', $p->meds_reconcile_note) }}" placeholder="Changes or questions for the doctor (optional)" aria-label="Reconciliation note">
                </div>
                @break

            @case(5)
                <div class="kc-card" style="padding:20px;margin-bottom:16px">
                    <h2 style="font-size:18px;margin-top:0">Upload admission documents</h2>
                    <form method="POST" action="{{ route('facility.admissions.save', [$client->id, 5]) }}" enctype="multipart/form-data" style="display:flex;gap:10px;flex-wrap:wrap;align-items:end">
                        @csrf
                        <div class="kc-field" style="margin:0"><label for="f-cat">Document</label>
                            <select id="f-cat" name="category" class="kc-input" style="width:auto">@foreach(config('admission.document_categories') as $c)<option>{{ $c }}</option>@endforeach</select></div>
                        <div class="kc-field" style="margin:0"><label for="f-doc">File (PDF or photo)</label><input id="f-doc" type="file" name="document" class="kc-input" required accept=".pdf,image/*,.doc,.docx"></div>
                        <button class="kc-btn kc-btn--primary" type="submit">Upload</button>
                    </form>
                    <div style="margin-top:14px">
                        @forelse($documents as $d)
                            <div style="padding:6px 0;border-top:1px solid var(--kc-line)">✓ <b>{{ $d->category }}</b> <span class="kc-list-sub">· {{ \Illuminate\Support\Carbon::parse($d->created_at)->format('M j, Y') }}</span>
                                <a href="{{ route('facility.patient-documents.download', $d->id) }}" style="margin-left:6px">Open</a></div>
                        @empty
                            <p class="kc-hint">Nothing uploaded yet. Washington homes usually need the DSHS assessment, TB test, physician orders and POLST.</p>
                        @endforelse
                    </div>
                </div>
                <div class="kc-card" style="padding:20px">
                    <h2 style="font-size:18px;margin-top:0">Admission agreement</h2>
                    @forelse($packets as $pk)
                        <p style="margin:4px 0">{{ $pk->packet_name }} · <span class="kc-pill kc-pill--{{ $pk->signed_at || $pk->status === 'signed' ? 'completed' : 'scheduled' }}">{{ $pk->signed_at || $pk->status === 'signed' ? 'Signed' : ucfirst($pk->status) }}</span>
                            <a href="{{ route('facility.admission-packets.show', $pk->id) }}" style="margin-left:6px">Open</a></p>
                    @empty
                        <p class="kc-hint">No agreement yet. Make one and send it to the resident or family to sign on their phone.</p>
                    @endforelse
                    <a class="kc-btn kc-btn--ghost kc-btn--sm" href="{{ route('facility.admission-packets.create', ['client_id' => $client->id, 'resident_name' => $client->name]) }}">+ New admission agreement</a>
                </div>
                <p style="margin-top:16px"><a class="kc-btn kc-btn--primary" href="{{ route('facility.admissions.step', [$client->id, 6]) }}">Next: review</a></p>
                @break

            @case(6)
                <div class="kc-card" style="padding:20px">
                    <h2 style="font-size:18px;margin-top:0">Ready to finish?</h2>
                    @php $missing = collect($checklist)->where('done', false); @endphp
                    @if($missing->isEmpty())
                        <p style="color:var(--kc-teal-deep);font-weight:800">Everything is done. 🎉</p>
                    @else
                        <p>{{ $missing->count() }} {{ \Illuminate\Support\Str::plural('item', $missing->count()) }} still missing. You can finish now and add them later; they stay on the checklist.</p>
                    @endif
                    <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:10px">
                        <form method="POST" action="{{ route('facility.admissions.save', [$client->id, 6]) }}">@csrf<button class="kc-btn kc-btn--primary" type="submit">Finish and open the Kardex</button></form>
                        <a class="kc-btn kc-btn--ghost" href="{{ route('facility.care-plans.create', $client->id) }}">Start the care plan</a>
                    </div>
                </div>
                @break
        @endswitch

        @if($step !== 5 && $step !== 6)
            <div style="display:flex;gap:10px;margin-top:18px;flex-wrap:wrap">
                <button class="kc-btn kc-btn--primary" type="submit">{{ $isNew ? 'Save and continue' : 'Save and next' }}</button>
                @unless($isNew)<button class="kc-btn kc-btn--ghost" type="submit" name="go" value="stay">Save</button>@endunless
            </div>
        </form>
        @endif
        </div>

        @unless($isNew)
            <aside class="kc-card" style="padding:18px;align-self:start">
                <h2 style="font-size:16px;margin:0 0 4px">Admission checklist</h2>
                <p class="kc-hint" style="margin-top:0">{{ \App\Support\Admission::percent($checklist) }}% complete</p>
                <div class="kc-bar" style="margin-bottom:10px"><span style="width:{{ \App\Support\Admission::percent($checklist) }}%"></span></div>
                @foreach($checklist as $item)
                    <a href="{{ route('facility.admissions.step', [$client->id, $item['step']]) }}" style="display:flex;gap:8px;padding:5px 0;text-decoration:none;color:{{ $item['done'] ? 'var(--kc-teal-deep)' : 'var(--kc-ink)' }}">
                        <span aria-hidden="true">{{ $item['done'] ? '✓' : '○' }}</span><span>{{ $item['label'] }}<span class="kc-sr-only">{{ $item['done'] ? ' (done)' : ' (to do)' }}</span></span>
                    </a>
                @endforeach
                <a class="kc-btn kc-btn--ghost kc-btn--sm" style="margin-top:10px" href="{{ route('facility.kardex.show', $client->id) }}">View Kardex</a>
            </aside>
        @endunless
    </div>
</div>
@endsection
