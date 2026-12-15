{{-- Who did what, in order. Needs $order (with events). --}}
@php $tz = config('app.local_timezone'); $initial = ['home' => 'H', 'provider' => 'Dr', 'pharmacy' => 'Rx', 'system' => '•']; @endphp
<ul class="rx-tl">
    @forelse($order->events as $e)
        <li>
            <span class="rx-dot rx-dot--{{ $e->actor }}" aria-hidden="true">{{ $initial[$e->actor] ?? '•' }}</span>
            <div style="flex:1;min-width:0">
                <div><b>{{ config('pharmacy.events.' . $e->event, ucfirst($e->event)) }}</b> <span class="rx-mute">· {{ $e->actor_name ?: ucfirst($e->actor) }} · {{ $e->created_at->timezone($tz)->format('M j, g:i A') }}</span></div>
                @if($e->note)<div class="rx-note">{{ $e->note }}</div>@endif
            </div>
        </li>
    @empty
        <li class="rx-mute">No activity yet.</li>
    @endforelse
</ul>
