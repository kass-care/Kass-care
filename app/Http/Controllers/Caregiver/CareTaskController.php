<?php

namespace App\Http\Controllers\Caregiver;

use App\Http\Controllers\Controller;
use App\Models\CarePlan;
use App\Models\CareTaskCheck;
use App\Models\Client;
use App\Models\Visit;
use App\Support\CareTasks;
use Illuminate\Http\Request;

/** The caregiver's daily care checklist, built from each resident's care plan. */
class CareTaskController extends Controller
{
    /** Residents in this caregiver's home (the Client scope limits it to their home). */
    public function index()
    {
        $today = CareTasks::today();
        $user = auth()->user();

        // Clients this caregiver visits today come first (home care agencies).
        $visitToday = Visit::where('caregiver_id', $user->id)
            ->whereDate('visit_date', $today)
            ->pluck('id', 'client_id');

        $rows = Client::current()->orderBy('name')->get()->map(function (Client $c) use ($today, $visitToday) {
            $tasks = CareTasks::tasksFor($c);

            return (object) [
                'client' => $c,
                'has_plan' => $tasks->isNotEmpty() || CarePlan::activeFor($c->id),
                'summary' => CareTasks::summary($tasks, CareTasks::latestFor($c->id, $today)),
                'visit_id' => $visitToday->get($c->id),
            ];
        })->sortByDesc(fn ($r) => $r->visit_id ? 1 : 0)->values();

        return view('caregiver.care-tasks.index', compact('rows', 'today'));
    }

    public function show(Request $request, $clientId)
    {
        $client = Client::findOrFail($clientId);
        $today = CareTasks::today();
        $plan = CarePlan::activeFor($client->id);
        $tasks = CareTasks::tasksFor($client, $plan);
        $latest = CareTasks::latestFor($client->id, $today);
        $summary = CareTasks::summary($tasks, $latest);
        $visitId = $this->visitId($request->integer('visit_id'), $client->id);

        return view('caregiver.care-tasks.show', compact('client', 'plan', 'tasks', 'latest', 'summary', 'today', 'visitId'));
    }

    public function store(Request $request, $clientId)
    {
        $client = Client::findOrFail($clientId);
        $tasks = CareTasks::tasksFor($client)->keyBy('key');
        abort_if($tasks->isEmpty(), 422, 'This resident has no care plan tasks yet.');

        $data = $request->validate([
            'status' => ['nullable', 'array'],
            'status.*' => ['nullable', 'in:' . implode(',', array_keys(CareTaskCheck::STATUSES))],
            'note' => ['nullable', 'array'],
            'note.*' => ['nullable', 'string', 'max:500'],
            'visit_id' => ['nullable', 'integer'],
        ]);

        $user = auth()->user();
        $today = CareTasks::today();
        $plan = CarePlan::activeFor($client->id);
        $visitId = $this->visitId((int) ($data['visit_id'] ?? 0), $client->id);
        $saved = 0;

        foreach (($data['status'] ?? []) as $key => $status) {
            if (! $status || ! $tasks->has($key)) {
                continue;
            }
            $note = trim((string) ($data['note'][$key] ?? '')) ?: null;
            if ($status === 'refused' && ! $note) {
                return back()->withInput()->withErrors(["note.$key" => 'Please write what happened when ' . $tasks[$key]->title . ' was refused.']);
            }
        }

        foreach (($data['status'] ?? []) as $key => $status) {
            if (! $status || ! $tasks->has($key)) {
                continue;
            }
            $note = trim((string) ($data['note'][$key] ?? '')) ?: null;
            CareTaskCheck::create([
                'facility_id' => $client->facility_id,
                'client_id' => $client->id,
                'care_plan_id' => $plan?->id,
                'section_key' => $key,
                'task_label' => $tasks[$key]->title,
                'care_date' => $today,
                'status' => $status,
                'note' => $note,
                'user_id' => $user->id,
                'visit_id' => $visitId,
                'checked_at' => now(),
            ]);
            if ($status === 'refused') {
                CareTasks::alertRefusal($client, $tasks[$key]->title, $user->name, $note);
            }
            $saved++;
        }

        if (! $saved) {
            return back()->with('error', 'Choose Done, Refused or Not needed for at least one task.');
        }

        return redirect()->route('caregiver.care-tasks.show', array_filter(['client' => $client->id, 'visit_id' => $visitId]))
            ->with('success', $saved . ' ' . str('task')->plural($saved) . ' saved.');
    }

    /** Only link a visit that belongs to this caregiver and this resident. */
    private function visitId(int $id, int $clientId): ?int
    {
        if (! $id) {
            return null;
        }

        return Visit::whereKey($id)->where('client_id', $clientId)->where('caregiver_id', auth()->id())->value('id');
    }
}
