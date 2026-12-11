<?php

namespace App\Http\Controllers\Facility;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Facility;
use App\Models\User;
use App\Models\Visit;
use App\Support\Geo;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Home care agency tools (useful to any home): the day's schedule with
 * client addresses, caregiver timesheets, the EVV export (the six federal
 * Electronic Visit Verification elements) and each client's home details.
 */
class AgencyController extends Controller
{
    private function facility(): Facility
    {
        $id = Tenant::selectedFacilityId(auth()->user());
        abort_unless($id, 403, 'Please choose a facility first.');

        return Facility::findOrFail($id);
    }

    private function tz(): string
    {
        return config('app.local_timezone', 'America/Los_Angeles');
    }

    /** [from, to] as local dates; defaults to this week, Monday to Sunday. */
    private function range(Request $request): array
    {
        $tz = $this->tz();
        try {
            $from = $request->filled('from') ? Carbon::parse($request->input('from'), $tz) : now($tz)->startOfWeek();
            $to = $request->filled('to') ? Carbon::parse($request->input('to'), $tz) : now($tz)->endOfWeek();
        } catch (\Throwable) {
            $from = now($tz)->startOfWeek();
            $to = now($tz)->endOfWeek();
        }
        if ($to->lt($from)) {
            [$from, $to] = [$to, $from];
        }
        if ($from->diffInDays($to) > 62) {
            $to = $from->copy()->addDays(62);
        }

        return [$from->startOfDay(), $to->endOfDay()];
    }

    private function local($value): ?Carbon
    {
        return $value ? Carbon::parse($value, 'UTC')->timezone($this->tz()) : null;
    }

    public function schedule(Request $request)
    {
        $facility = $this->facility();
        $tz = $this->tz();
        try {
            $day = $request->filled('date') ? Carbon::parse($request->input('date'), $tz) : now($tz);
        } catch (\Throwable) {
            $day = now($tz);
        }

        $visits = Visit::withoutGlobalScopes()->with(['client', 'caregiver'])
            ->where('facility_id', $facility->id)
            ->whereDate('visit_date', $day->toDateString())
            ->get()
            ->sortBy(fn ($v) => [$v->caregiver?->name ?? 'zzz', $v->scheduled_start ?? '99:99'])
            ->groupBy(fn ($v) => $v->caregiver?->name ?? 'Not assigned');

        return view('facility.agency.schedule', [
            'facility' => $facility,
            'day' => $day,
            'groups' => $visits,
            'services' => config('home_care.services'),
        ]);
    }

    public function timesheets(Request $request)
    {
        $facility = $this->facility();
        [$from, $to] = $this->range($request);
        $rows = $this->workedVisits($facility, $from, $to);

        if ($request->input('format') === 'csv') {
            return $this->csv("timesheets-{$from->toDateString()}-to-{$to->toDateString()}.csv",
                ['Caregiver', 'Date', 'Client', 'Service', 'Check in', 'Check out', 'Hours', 'Check-in location', 'Check-out location'],
                $rows->map(fn ($r) => [$r->caregiver, $r->date, $r->client, $r->service, $r->in, $r->out, number_format($r->hours, 2), $r->inLocation, $r->outLocation]));
        }

        $byCaregiver = $rows->groupBy('caregiver')->map(fn (Collection $g) => (object) [
            'rows' => $g, 'hours' => $g->sum('hours'), 'visits' => $g->count(), 'flags' => $g->where('flagged', true)->count(),
        ])->sortKeys();

        return view('facility.agency.timesheets', compact('facility', 'from', 'to', 'byCaregiver'));
    }

    public function evv(Request $request)
    {
        $facility = $this->facility();
        [$from, $to] = $this->range($request);
        $rows = $this->workedVisits($facility, $from, $to);

        if ($request->input('format') === 'csv') {
            return $this->csv("evv-{$from->toDateString()}-to-{$to->toDateString()}.csv",
                ['Client name', 'Client ProviderOne ID', 'Caregiver name', 'Caregiver ProviderOne ID', 'Service code', 'Service',
                    'Date of service', 'Start time', 'End time', 'Start latitude', 'Start longitude', 'End latitude', 'End longitude',
                    'Service location', 'Location check (start)', 'Location check (end)', 'KassCare visit ID'],
                $rows->map(fn ($r) => [$r->client, $r->clientMedicaid, $r->caregiver, $r->caregiverP1, $r->serviceCode, $r->service,
                    $r->date, $r->inIso, $r->outIso, $r->inLat, $r->inLng, $r->outLat, $r->outLng, $r->address,
                    $r->inLocation, $r->outLocation, $r->id]));
        }

        $missing = [
            'client_id' => $rows->filter(fn ($r) => ! $r->clientMedicaid)->pluck('client')->unique()->values(),
            'caregiver_id' => $rows->filter(fn ($r) => ! $r->caregiverP1)->pluck('caregiver')->unique()->values(),
            'service' => $rows->filter(fn ($r) => ! $r->serviceCode)->count(),
            'location' => $rows->where('flagged', true)->count(),
        ];

        return view('facility.agency.evv', compact('facility', 'from', 'to', 'rows', 'missing'));
    }

    /** Completed visits with real check-in and check-out times, ready for payroll and EVV. */
    private function workedVisits(Facility $facility, Carbon $from, Carbon $to): Collection
    {
        $services = config('home_care.services');

        return Visit::withoutGlobalScopes()->with(['client', 'caregiver'])
            ->where('facility_id', $facility->id)
            ->whereNotNull('check_in_time')->whereNotNull('check_out_time')
            ->whereBetween('visit_date', [$from->toDateString(), $to->toDateString()])
            ->orderBy('visit_date')->orderBy('check_in_time')
            ->get()
            ->map(function (Visit $v) use ($services) {
                $in = $this->local($v->check_in_time);
                $out = $this->local($v->check_out_time);
                $c = $v->client;
                $flag = fn ($s) => in_array($s, [Geo::FAR, Geo::NO_GPS], true);

                return (object) [
                    'id' => $v->id,
                    'caregiver' => $v->caregiver?->name ?? 'Not assigned',
                    'caregiverP1' => $v->caregiver?->providerone_id,
                    'client' => $c?->name ?? 'Client',
                    'clientMedicaid' => $c?->medicaid_id,
                    'address' => $c ? trim(implode(', ', array_filter([$c->address, $c->city, trim(($c->state ?? '') . ' ' . ($c->zip ?? ''))]))) : '',
                    'serviceCode' => $v->service_code,
                    'service' => $v->service_code ? ($services[$v->service_code] ?? $v->service_code) : ($v->activity ?: 'Visit'),
                    'date' => $in?->toDateString() ?? (string) $v->visit_date,
                    'in' => $in?->format('g:i A'),
                    'out' => $out?->format('g:i A'),
                    'inIso' => $in?->toIso8601String(),
                    'outIso' => $out?->toIso8601String(),
                    'hours' => ($in && $out) ? round(max(0, $in->diffInMinutes($out)) / 60, 2) : 0,
                    'inLat' => $v->check_in_latitude, 'inLng' => $v->check_in_longitude,
                    'outLat' => $v->check_out_latitude, 'outLng' => $v->check_out_longitude,
                    'inLocation' => Geo::label($v->check_in_location_status, $v->check_in_distance_m),
                    'outLocation' => Geo::label($v->check_out_location_status, $v->check_out_distance_m),
                    'flagged' => $flag($v->check_in_location_status) || $flag($v->check_out_location_status),
                ];
            });
    }

    private function csv(string $name, array $header, $rows)
    {
        $clean = function ($v) {
            $v = (string) ($v ?? '');
            // keep spreadsheet programs from running a cell as a formula
            return preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;
        };

        return response()->streamDownload(function () use ($header, $rows, $clean) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $header);
            foreach ($rows as $row) {
                fputcsv($out, array_map($clean, $row));
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // ---- client home details

    public function editHome($clientId)
    {
        $facility = $this->facility();
        $client = Client::withoutGlobalScopes()->where('facility_id', $facility->id)->findOrFail($clientId);

        return view('facility.agency.client-home', compact('facility', 'client'));
    }

    public function updateHome(Request $request, $clientId)
    {
        $facility = $this->facility();
        $client = Client::withoutGlobalScopes()->where('facility_id', $facility->id)->findOrFail($clientId);
        $data = $request->validate([
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'state' => ['nullable', 'string', 'size:2'],
            'zip' => ['nullable', 'string', 'max:10'],
            'home_latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:home_longitude'],
            'home_longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:home_latitude'],
            'medicaid_id' => ['nullable', 'string', 'max:40'],
            'home_notes' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:40'],
        ]);
        $data['state'] = isset($data['state']) ? strtoupper($data['state']) : null;
        $client->forceFill($data)->save();

        return redirect()->route('facility.agency.client-home', $client->id)->with('success', 'Home details saved.');
    }
}
