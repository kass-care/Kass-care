<?php

namespace App\Http\Controllers\Facility;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Support\CareTasks;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** For the owner: what care was given today, resident by resident. */
class CareTaskReportController extends Controller
{
    public function index(Request $request)
    {
        $facilityId = Tenant::selectedFacilityId(auth()->user());
        abort_unless($facilityId, 403, 'Please choose a facility first.');

        $tz = config('app.local_timezone');
        try {
            $day = $request->filled('date') ? Carbon::parse($request->input('date'), $tz) : now($tz);
        } catch (\Throwable) {
            $day = now($tz);
        }
        $date = $day->toDateString();

        $rows = Client::withoutGlobalScopes()->current()->where('facility_id', $facilityId)->orderBy('name')->get()
            ->map(function (Client $c) use ($date) {
                $tasks = CareTasks::tasksFor($c);
                $latest = CareTasks::latestFor($c->id, $date);

                return (object) [
                    'client' => $c,
                    'tasks' => $tasks,
                    'latest' => $latest,
                    'history' => CareTasks::historyFor($c->id, $date),
                    'summary' => CareTasks::summary($tasks, $latest),
                ];
            });

        $totals = [
            'done' => $rows->sum(fn ($r) => $r->summary['done']),
            'open' => $rows->sum(fn ($r) => $r->summary['open']),
            'refused' => $rows->sum(fn ($r) => $r->summary['refused']),
            'no_plan' => $rows->filter(fn ($r) => $r->tasks->isEmpty())->count(),
        ];

        return view('facility.care-tasks.index', compact('rows', 'day', 'totals'));
    }
}
