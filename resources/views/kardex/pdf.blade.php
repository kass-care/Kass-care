<!DOCTYPE html>
<html><head><meta charset="utf-8">
<style>
    @page { margin: 28px 30px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; }
    .kardex { font-size: 11px !important; }
    .pb { page-break-after: always; }
    .hdr { font-size: 9px; color: #4a6b63; margin-bottom: 6px; }
</style></head>
<body>
@foreach($cards as $i => $card)
    <div class="{{ $i < count($cards) - 1 ? 'pb' : '' }}">
        <div class="hdr">Kardex · CONFIDENTIAL — contains protected health information · Printed {{ now(config('app.local_timezone'))->format('M j, Y g:i A') }}</div>
        @include('kardex._card', $card)
    </div>
@endforeach
</body></html>
