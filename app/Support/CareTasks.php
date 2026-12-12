<?php

namespace App\Support;

use App\Models\Alert;
use App\Models\CarePlan;
use App\Models\CareTaskCheck;
use App\Models\Client;
use App\Models\Facility;
use Illuminate\Support\Collection;

/**
 * Turns a resident's active Negotiated Care Plan into a daily checklist.
 * Every care-plan area where staff help is written down ("How staff will
 * help") becomes one task.
 */
class CareTasks
{
    public static function today(): string
    {
        return now(config('app.local_timezone'))->toDateString();
    }

    /** @return Collection<int, object{key:string,title:string,support:string,how_often:string,who:string}> */
    public static function tasksFor(Client $client, ?CarePlan $plan = null): Collection
    {
        $plan ??= CarePlan::activeFor($client->id);
        if (! $plan) {
            return collect();
        }

        $tasks = collect();
        foreach (config('care_plan.sections') as $key => [$title]) {
            $s = $plan->section($key);
            $support = trim((string) $s['support']);
            if ($support === '') {
                continue;
            }
            $tasks->push((object) [
                'key' => $key,
                'title' => $title,
                'support' => $support,
                'how_often' => trim((string) $s['how_often']),
                'who' => trim((string) $s['who']),
            ]);
        }

        return $tasks;
    }

    /** Latest tick per task for one resident on one day: [section_key => CareTaskCheck]. */
    public static function latestFor(int $clientId, string $date): Collection
    {
        return CareTaskCheck::with('user:id,name')
            ->where('client_id', $clientId)
            ->whereDate('care_date', $date)
            ->orderBy('checked_at')->orderBy('id')
            ->get()
            ->keyBy('section_key');
    }

    /** All ticks for one resident on one day, newest first. */
    public static function historyFor(int $clientId, string $date): Collection
    {
        return CareTaskCheck::with('user:id,name')
            ->where('client_id', $clientId)
            ->whereDate('care_date', $date)
            ->orderByDesc('checked_at')->orderByDesc('id')
            ->get();
    }

    /** Counts for a list of tasks against the day's latest ticks. */
    public static function summary(Collection $tasks, Collection $latest): array
    {
        $done = $refused = $skipped = 0;
        foreach ($tasks as $t) {
            $status = $latest->get($t->key)?->status;
            $done += $status === 'done';
            $refused += $status === 'refused';
            $skipped += $status === 'not_needed';
        }
        $total = $tasks->count();

        return [
            'total' => $total,
            'done' => $done,
            'refused' => $refused,
            'not_needed' => $skipped,
            'open' => max(0, $total - $done - $refused - $skipped),
            'percent' => $total ? (int) round(100 * ($done + $skipped) / $total) : 0,
        ];
    }

    /** Tell the owner when a resident refuses care (in the app only). */
    public static function alertRefusal(Client $client, string $taskTitle, string $who, ?string $note): void
    {
        try {
            Alert::withoutGlobalScopes()->forceCreate([
                'organization_id' => Facility::whereKey($client->facility_id)->value('organization_id') ?: 1,
                'facility_id' => $client->facility_id,
                'client_id' => $client->id,
                'type' => 'care_refused',
                'severity' => 'medium',
                'title' => "{$client->name} refused: {$taskTitle}",
                'message' => "{$who} recorded that {$client->name} refused {$taskTitle}." . ($note ? " Note: {$note}" : '') . ' Follow the care plan and tell the provider if this keeps happening.',
                'resolved' => false,
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
