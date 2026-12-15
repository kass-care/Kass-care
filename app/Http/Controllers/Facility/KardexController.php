<?php

namespace App\Http\Controllers\Facility;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Support\Kardex;
use App\Support\PrivateFiles;
use App\Support\Tenant;
use Barryvdh\DomPDF\Facade\Pdf;

class KardexController extends Controller
{
    private function client($id): Client
    {
        $facilityId = Tenant::selectedFacilityId(auth()->user());
        abort_unless($facilityId, 403, 'Please choose a facility first.');

        return Client::withoutGlobalScopes()->where('facility_id', $facilityId)->findOrFail($id);
    }

    public function show($id)
    {
        $k = Kardex::for($this->client($id));
        $photoSrc = $k->client->photo ? route('client-photo', $k->client->id) : null;

        return view('facility.kardex.show', compact('k', 'photoSrc'));
    }

    /** Printable Kardex (one page per resident) for the binder by the med cart. */
    public function pdf($id = null)
    {
        $facilityId = Tenant::selectedFacilityId(auth()->user());
        abort_unless($facilityId, 403);
        $clients = $id ? collect([$this->client($id)])
            : Client::withoutGlobalScopes()->current()->where('facility_id', $facilityId)->orderBy('name')->get();

        $cards = $clients->map(fn (Client $c) => ['k' => Kardex::for($c), 'photoSrc' => self::dataUri($c->photo)]);
        \App\Services\AuditLogger::log(action: 'kardex_printed', description: 'Printed Kardex (' . $cards->count() . ')',
            targetType: 'client', targetId: $id, clientId: $id);

        return Pdf::loadView('kardex.pdf', ['cards' => $cards])->setPaper('letter')
            ->download($id ? 'kardex-' . $id . '.pdf' : 'kardex-all-residents.pdf');
    }

    public static function dataUri(?string $path): ?string
    {
        try {
            $disk = PrivateFiles::diskFor($path);
            if (! $disk) {
                return null;
            }
            $bytes = \Storage::disk($disk)->get($path);
            $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);

            return str_starts_with((string) $mime, 'image/') && $mime !== 'image/heic' ? 'data:' . $mime . ';base64,' . base64_encode($bytes) : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
