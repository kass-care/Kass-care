@php
    $labels = ['Requested', 'Signed', 'Sent', 'At pharmacy', 'Filled', 'Delivered', 'At home'];
    $at = ['requested' => 0, 'pending' => 1, 'sent' => 2, 'received' => 3, 'problem' => 3, 'filled' => 4, 'delivered' => 5, 'completed' => 7][$order->status] ?? -1;
@endphp
@if($at >= 0)
<div class="rx-steps" aria-label="Order progress">
    @foreach($labels as $i => $l)
        <div class="{{ $i < $at ? 'done' : ($i === $at ? 'now' : '') }}">{{ $l }}</div>
    @endforeach
</div>
@endif
