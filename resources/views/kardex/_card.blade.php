{{-- One resident's Kardex. Table layout so it works on screen, on phones and in the PDF. Needs $k (App\Support\Kardex::for) and $photoSrc. --}}
@php
    $p = $k->profile; $c = $k->client;
    $box = 'border:1px solid #d9e6e2;border-radius:10px;padding:10px 12px;margin-bottom:10px;background:#fff';
    $h = 'font-size:11px;letter-spacing:.06em;text-transform:uppercase;color:#4a6b63;font-weight:800;margin:0 0 6px';
    $row = function ($label, $value) { return $value ? '<div style="margin:2px 0"><span style="color:#4a6b63">' . e($label) . ':</span> <b>' . e($value) . '</b></div>' : ''; };
@endphp
<div class="kardex" style="font-family:inherit;color:#10302a;font-size:14px;line-height:1.4">
    {{-- Header --}}
    <table style="width:100%;border-collapse:collapse;margin-bottom:10px"><tr>
        <td style="width:84px;vertical-align:top">
            @if($photoSrc)
                <img src="{{ $photoSrc }}" alt="{{ __('Photo of :name', ['name' => $c->name]) }}" style="width:76px;height:76px;object-fit:cover;border-radius:12px;border:2px solid #0f766e">
            @else
                <div style="width:76px;height:76px;border-radius:12px;background:#e6f2ef;color:#0f766e;font-size:30px;font-weight:800;text-align:center;line-height:76px">{{ mb_substr($c->name, 0, 1) }}</div>
            @endif
        </td>
        <td style="vertical-align:top;padding-left:10px">
            <div style="font-size:22px;font-weight:800;line-height:1.15">{{ $c->name }}</div>
            @if($p->preferred_name)<div>{{ __('Likes to be called') }}: <b>{{ $p->preferred_name }}</b></div>@endif
            <div style="color:#4a6b63">
                @if($c->room){{ __('Room') }} {{ $c->room }} · @endif
                @if($k->age){{ __(':n years old', ['n' => $k->age]) }}@endif
                @if($c->date_of_birth) · {{ __('Born') }} {{ \Illuminate\Support\Carbon::parse($c->date_of_birth)->format('m/d/Y') }}@endif
                @if($p->language) · {{ __('Speaks') }} {{ $p->language }}@endif
            </div>
        </td>
    </tr></table>

    {{-- Code status: the first thing anyone sees --}}
    <div role="note" style="border-radius:10px;padding:10px 14px;margin-bottom:10px;font-weight:800;font-size:17px;color:#fff;background:{{ $k->code_danger ? '#b42318' : '#0f766e' }}">
        {{ __('CODE STATUS') }}: {{ __($k->code_label) }}
        @if($p->polst_on_file)<span style="font-weight:600;font-size:13px"> · {{ __('POLST on file') }}</span>@endif
    </div>

    {{-- Allergies --}}
    <div style="border-radius:10px;padding:10px 14px;margin-bottom:10px;border:2px solid {{ $k->allergies ? '#b42318' : '#d9e6e2' }};background:{{ $k->allergies ? '#fff1f0' : '#fff' }}">
        <span style="font-weight:800;color:{{ $k->allergies ? '#b42318' : '#4a6b63' }}">{{ __('ALLERGIES') }}:</span>
        <b>{{ $k->allergies ?: __('Not recorded — ask the owner') }}</b>
    </div>

    @if($p->elopement_risk || in_array($p->fall_risk, ['high'], true))
        <div style="border-radius:10px;padding:8px 14px;margin-bottom:10px;background:#fff7e6;border:1px solid #f0b429;font-weight:700;color:#7a4b00">
            @if($p->fall_risk === 'high')⚠ {{ __('High fall risk') }}@endif
            @if($p->fall_risk === 'high' && $p->elopement_risk) · @endif
            @if($p->elopement_risk)⚠ {{ __('May wander or leave the home') }}@endif
        </div>
    @endif

    @if($p->special_instructions)
        <div style="{{ $box }};border-left:5px solid #0f766e">
            <p style="{{ $h }}">{{ __('Most important instructions') }}</p>
            <div style="white-space:pre-line">{{ $p->special_instructions }}</div>
        </div>
    @endif

    <table class="kx-cols" style="width:100%;border-collapse:separate;border-spacing:0"><tr>
    <td style="vertical-align:top;width:50%;padding-right:5px">
        <div style="{{ $box }}">
            <p style="{{ $h }}">{{ __('Health problems') }}</p>
            @forelse($k->diagnoses as $d)<div>• {{ $d }}</div>@empty<div style="color:#4a6b63">{{ __('None recorded') }}</div>@endforelse
        </div>
        <div style="{{ $box }}">
            <p style="{{ $h }}">{{ __('Eating and drinking') }}</p>
            {!! $row(__('Diet'), $p->diet ? __($p->label('diet')) : null) !!}
            {!! $row(__('Food texture'), $p->texture ? __($p->label('texture')) : null) !!}
            {!! $row(__('Liquids'), $p->liquids ? __($p->label('liquids')) : null) !!}
            @if($p->diet_notes)<div style="color:#4a6b63">{{ $p->diet_notes }}</div>@endif
            @if(! $p->diet && ! $p->texture && ! $p->liquids && ! $p->diet_notes)<div style="color:#4a6b63">{{ __('None recorded') }}</div>@endif
        </div>
        <div style="{{ $box }}">
            <p style="{{ $h }}">{{ __('Moving and safety') }}</p>
            {!! $row(__('Walking'), $p->mobility ? __($p->label('mobility')) : null) !!}
            {!! $row(__('Transfers'), $p->transfer ? __($p->label('transfer')) : null) !!}
            {!! $row(__('Fall risk'), $p->fall_risk ? __($p->label('fall_risk')) : null) !!}
            {!! $row(__('Memory'), $p->cognition ? __($p->label('cognition')) : null) !!}
            {!! $row(__('Continence'), $p->continence ? __($p->label('continence')) : null) !!}
            {!! $row(__('Glasses, hearing aids, dentures'), $p->aids) !!}
            @if(! $p->mobility && ! $p->transfer && ! $p->fall_risk && ! $p->cognition && ! $p->continence && ! $p->aids)<div style="color:#4a6b63">{{ __('None recorded') }}</div>@endif
        </div>
        @if($p->behaviors)
            <div style="{{ $box }}">
                <p style="{{ $h }}">{{ __('Behaviours and what helps') }}</p>
                <div style="white-space:pre-line">{{ $p->behaviors }}</div>
            </div>
        @endif
    </td>
    <td style="vertical-align:top;width:50%;padding-left:5px">
        <div style="{{ $box }}">
            <p style="{{ $h }}">{{ __('Medicines') }}</p>
            @forelse($k->meds as $m)
                <div style="padding:4px 0;border-top:1px solid #eef4f2">
                    <b>{{ $m->name }}</b> {{ $m->dose }}@if($m->route) · {{ $m->route }}@endif
                    @if($m->controlled)<span style="color:#b42318;font-weight:800"> · {{ __('Controlled') }}</span>@endif
                    <div style="color:#4a6b63;font-size:13px">{{ $m->prn ? __('As needed') : $m->times }}@if($m->instructions) · {{ $m->instructions }}@endif</div>
                </div>
            @empty
                <div style="color:#4a6b63">{{ __('None recorded') }}</div>
            @endforelse
        </div>
        <div style="{{ $box }}">
            <p style="{{ $h }}">{{ __('Care plan: how to help') }}</p>
            @forelse($k->support as $t)
                <div style="padding:4px 0;border-top:1px solid #eef4f2"><b>{{ __($t->title) }}</b><div style="font-size:13px">{{ $t->support }}@if($t->how_often) <span style="color:#4a6b63">({{ $t->how_often }})</span>@endif</div></div>
            @empty
                <div style="color:#4a6b63">{{ __('No care plan yet') }}</div>
            @endforelse
        </div>
        <div style="{{ $box }}">
            <p style="{{ $h }}">{{ __('Who to call') }}</p>
            @if($p->legal_name)<div><b>{{ $p->legal_name }}</b> · {{ __($p->label('legal_type') ?? '') }}@if($p->legal_phone) · <a href="tel:{{ preg_replace('/[^0-9+]/', '', $p->legal_phone) }}">{{ $p->legal_phone }}</a>@endif</div>@endif
            @foreach($k->contacts as $ct)
                <div>{{ $ct['name'] }}@if(! empty($ct['relationship'])) ({{ $ct['relationship'] }})@endif @if(! empty($ct['phone'])) · <a href="tel:{{ preg_replace('/[^0-9+]/', '', $ct['phone']) }}">{{ $ct['phone'] }}</a>@endif</div>
            @endforeach
            @if(! $p->legal_name && ! $k->contacts)<div style="color:#4a6b63">{{ __('None recorded') }}</div>@endif
            <div style="margin-top:6px;border-top:1px solid #eef4f2;padding-top:6px">
                {!! $row(__('Doctor'), $c->primary_care_provider) !!}
                {!! $row(__('Psychiatrist'), $c->psychiatrist) !!}
                {!! $row(__('Specialist'), $c->cardiologist) !!}
                {!! $row(__('Pharmacy'), $c->pharmacy) !!}
            </div>
        </div>
    </td>
    </tr></table>
</div>
