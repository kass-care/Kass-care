<?php

namespace App\Http\Controllers\Facility;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Facility;
use App\Support\InspectionBinder;
use App\Support\Tenant;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** One-click inspection binder: a PDF per resident, one for the home, or all of them in a ZIP. */
class InspectionBinderController extends Controller
{
    private function facility(): Facility
    {
        $id = Tenant::selectedFacilityId(auth()->user());
        abort_unless($id, 403, 'Please choose a facility first.');

        return Facility::findOrFail($id);
    }

    public function index(Request $request)
    {
        $facility = $this->facility();
        [$from, $to] = InspectionBinder::period($request->input('from'), $request->input('to'));
        $residents = Client::withoutGlobalScopes()->where('facility_id', $facility->id)->orderBy('name')->get();

        return view('facility.inspection.index', compact('facility', 'residents', 'from', 'to'));
    }

    public function resident(Request $request, $clientId)
    {
        $facility = $this->facility();
        $client = Client::withoutGlobalScopes()->where('facility_id', $facility->id)->findOrFail($clientId);
        [$from, $to] = InspectionBinder::period($request->input('from'), $request->input('to'));
        InspectionBinder::audit('resident', $client, $from, $to);

        return $this->residentPdf($facility, $client, $from, $to)
            ->download($this->name($client->name, $from, $to));
    }

    public function home(Request $request)
    {
        $facility = $this->facility();
        [$from, $to] = InspectionBinder::period($request->input('from'), $request->input('to'));
        InspectionBinder::audit('home', null, $from, $to);

        return $this->homePdf($facility, $from, $to)->download($this->name($facility->name . ' home binder', $from, $to));
    }

    /** Everything in one ZIP: the home binder plus one PDF per resident. */
    public function all(Request $request)
    {
        $facility = $this->facility();
        [$from, $to] = InspectionBinder::period($request->input('from'), $request->input('to'));
        @set_time_limit(300);

        $zipPath = tempnam(sys_get_temp_dir(), 'kcbinder');
        $zip = new \ZipArchive;
        abort_unless($zip->open($zipPath, \ZipArchive::OVERWRITE) === true, 500, 'Could not make the ZIP file.');
        $zip->addFromString('00 - ' . $this->name($facility->name . ' home binder', $from, $to), $this->homePdf($facility, $from, $to)->output());

        foreach (Client::withoutGlobalScopes()->where('facility_id', $facility->id)->orderBy('name')->get() as $i => $client) {
            $zip->addFromString(sprintf('%02d - ', $i + 1) . $this->name($client->name, $from, $to), $this->residentPdf($facility, $client, $from, $to)->output());
        }
        $zip->close();
        InspectionBinder::audit('all', null, $from, $to);

        return response()->download($zipPath, Str::slug($facility->name) . '-inspection-binder-' . $to->toDateString() . '.zip', ['Content-Type' => 'application/zip'])
            ->deleteFileAfterSend(true);
    }

    private function residentPdf(Facility $facility, Client $client, $from, $to)
    {
        $data = InspectionBinder::resident($client, $from, $to) + ['facility' => $facility, 'printedBy' => auth()->user()->name];

        return Pdf::loadView('inspection.resident', $data)->setPaper('letter', 'portrait');
    }

    private function homePdf(Facility $facility, $from, $to)
    {
        $data = InspectionBinder::home($facility, $from, $to) + ['printedBy' => auth()->user()->name];

        return Pdf::loadView('inspection.home', $data)->setPaper('letter', 'portrait');
    }

    private function name(string $who, $from, $to): string
    {
        return Str::slug($who) . '-' . $from->toDateString() . '-to-' . $to->toDateString() . '.pdf';
    }
}
