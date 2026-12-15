<?php

namespace App\Http\Controllers\Caregiver;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Support\Kardex;

/** The caregiver's Kardex: the Client scope keeps it to residents in their own home. */
class KardexController extends Controller
{
    public function index()
    {
        $rows = Client::current()->orderBy('name')->get()->map(fn (Client $c) => Kardex::for($c));

        return view('caregiver.kardex.index', compact('rows'));
    }

    public function show($id)
    {
        $client = Client::current()->findOrFail($id);
        $k = Kardex::for($client);
        $photoSrc = $client->photo ? route('client-photo', $client->id) : null;
        \App\Services\AuditLogger::log(action: 'kardex_viewed', description: 'Viewed Kardex',
            targetType: 'client', targetId: $client->id, clientId: $client->id, clientName: $client->name);

        return view('caregiver.kardex.show', compact('k', 'photoSrc'));
    }
}
