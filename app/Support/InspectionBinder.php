<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\CarePlan;
use App\Models\CareTaskCheck;
use App\Models\Client;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Gathers what a licensor asks to see, for one resident or for the whole
 * home, over a chosen period. Everything comes from records KassCare
 * already keeps; nothing is typed again.
 */
class InspectionBinder
{
    public const MAX_DAYS = 92;

    public const MAR_CODES = ['given' => 'G', 'refused' => 'R', 'held' => 'H', 'missed' => 'M', 'side_effects' => 'S'];

    /** [from, to] as local dates from the request, defaulting to the last 30 days. */
    public static function period(?string $from, ?string $to): array
    {
        $tz = config('app.local_timezone');
        try {
            $end = $to ? Carbon::parse($to, $tz)->endOfDay() : now($tz)->endOfDay();
            $start = $from ? Carbon::parse($from, $tz)->startOfDay() : $end->copy()->subDays(29)->startOfDay();
        } catch (\Throwable) {
            $end = now($tz)->endOfDay();
            $start = $end->copy()->subDays(29)->startOfDay();
        }
        if ($start->gt($end)) {
            [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
        }
        if ($start->diffInDays($end) >= self::MAX_DAYS) {
            $start = $end->copy()->subDays(self::MAX_DAYS - 1)->startOfDay();
        }

        return [$start, $end];
    }

    private static function table(string $t): bool
    {
        static $seen = [];

        return $seen[$t] ??= Schema::hasTable($t);
    }

    /** Everything for one resident's binder. */
    public static function resident(Client $client, Carbon $from, Carbon $to): array
    {
        $utcFrom = $from->copy()->utc();
        $utcTo = $to->copy()->utc();
        $d1 = $from->toDateString();
        $d2 = $to->toDateString();

        $diagnoses = self::table('diagnoses')
            ? DB::table('diagnoses')->where('client_id', $client->id)->orderBy('icd_code')->get() : collect();

        $family = User::where('role', 'family')->where('client_id', $client->id)->whereNull('deactivated_at')->get(['name', 'email', 'phone', 'relationship']);

        $plan = CarePlan::activeFor($client->id);
        $planHistory = CarePlan::where('client_id', $client->id)->orderByDesc('version')->get(['id', 'version', 'status', 'effective_date', 'next_review_date', 'provider_signed_at', 'resident_signed_at']);

        $meds = DB::table('medications')->where('client_id', $client->id)
            ->where(fn ($q) => $q->where('status', 'active')->orWhere('updated_at', '>=', $utcFrom))
            ->orderBy('medication_name')->get();

        $mar = self::table('emar_administrations')
            ? DB::table('emar_administrations as e')->leftJoin('users as u', 'u.id', '=', 'e.caregiver_id')
                ->where('e.client_id', $client->id)->whereBetween('e.scheduled_date', [$d1, $d2])
                ->orderBy('e.scheduled_date')->get(['e.*', 'u.name as caregiver_name'])
            : collect();

        // MAR grid per month: [month label => [rows => [[med, slot, days => [d => code]]], days => n]]
        $grid = [];
        $exceptions = collect();
        $byKey = $mar->groupBy(fn ($r) => $r->medication_id . '|' . ($r->scheduled_time ?: '—'));
        $medNames = $meds->keyBy('id');
        $cursor = $from->copy()->startOfMonth();
        while ($cursor->lte($to)) {
            $label = $cursor->format('F Y');
            $first = $cursor->copy()->max($from)->day;
            $last = $cursor->copy()->endOfMonth()->min($to)->day;
            $rows = [];
            foreach ($meds as $m) {
                $slots = json_decode((string) $m->emar_times, true) ?: ['Morning'];
                foreach ((array) $slots as $slot) {
                    $days = [];
                    foreach ($byKey->get($m->id . '|' . $slot, collect()) as $r) {
                        $dt = Carbon::parse($r->scheduled_date);
                        if ($dt->format('Y-m') === $cursor->format('Y-m')) {
                            $days[$dt->day] = self::MAR_CODES[$r->status] ?? '?';
                        }
                    }
                    $rows[] = ['med' => $m->medication_name . ($m->dose ? " {$m->dose}" : ''), 'slot' => $slot, 'prn' => (bool) $m->is_prn, 'days' => $days];
                }
            }
            $grid[$label] = ['first' => $first, 'last' => $last, 'rows' => $rows];
            $cursor->addMonth();
        }
        foreach ($mar as $r) {
            if ($r->status !== 'given' || $r->notes || ($r->is_corrected ?? false)) {
                $exceptions->push((object) [
                    'date' => $r->scheduled_date, 'slot' => $r->scheduled_time, 'status' => $r->status,
                    'med' => $medNames[$r->medication_id]->medication_name ?? 'Medication',
                    'by' => $r->caregiver_name, 'notes' => $r->notes,
                    'corrected' => (bool) ($r->is_corrected ?? false), 'reason' => $r->correction_reason ?? null,
                ]);
            }
        }

        $prnDoses = $mar->filter(fn ($r) => ($r->scheduled_time ?? '') === 'PRN' && $r->status === 'given')->map(fn ($r) => (object) [
            'at' => $r->administered_at, 'med' => $medNames[$r->medication_id]->medication_name ?? 'Medication', 'by' => $r->caregiver_name,
            'reason' => $r->prn_reason ?? null, 'effect' => $r->prn_effect ?? null, 'effect_note' => $r->prn_effect_note ?? null,
        ])->values();
        $controlledLog = self::table('medication_stock_events')
            ? DB::table('medication_stock_events as e')->join('medications as m', 'm.id', '=', 'e.medication_id')->leftJoin('users as u', 'u.id', '=', 'e.user_id')
                ->where('e.client_id', $client->id)->where('m.is_controlled', true)->whereBetween('e.created_at', [$utcFrom, $utcTo])
                ->orderBy('e.created_at')->get(['e.*', 'm.medication_name', 'u.name as user_name'])
            : collect();

        $careLogs = DB::table('care_logs as l')->join('visits as v', 'v.id', '=', 'l.visit_id')
            ->leftJoin('users as u', 'u.id', '=', 'v.caregiver_id')
            ->where('v.client_id', $client->id)->whereBetween('l.created_at', [$utcFrom, $utcTo])
            ->orderBy('l.created_at')->get(['l.*', 'u.name as caregiver_name', 'v.visit_date']);

        $tasks = self::table('care_task_checks')
            ? CareTaskCheck::with('user:id,name')->where('client_id', $client->id)->whereBetween('care_date', [$d1, $d2])->orderBy('care_date')->orderBy('checked_at')->get()
            : collect();
        $taskDays = $tasks->groupBy(fn ($t) => $t->care_date->toDateString())->map(fn ($g) => [
            'done' => $g->where('status', 'done')->count(),
            'refused' => $g->where('status', 'refused')->count(),
            'not_needed' => $g->where('status', 'not_needed')->count(),
        ]);

        $incidents = DB::table('incident_reports as i')->leftJoin('users as u', 'u.id', '=', 'i.reported_by')
            ->where('i.client_id', $client->id)
            ->where(fn ($q) => $q->whereBetween('i.incident_datetime', [$utcFrom, $utcTo])
                ->orWhere(fn ($q) => $q->whereNull('i.incident_datetime')->whereBetween('i.created_at', [$utcFrom, $utcTo])))
            ->orderBy('i.incident_datetime')->get(['i.*', 'u.name as reporter']);

        $providerNotes = DB::table('provider_notes as n')->leftJoin('users as u', 'u.id', '=', 'n.provider_id')
            ->where('n.client_id', $client->id)->where('n.status', 'signed')
            ->whereBetween(DB::raw('coalesce(n.signed_at, n.created_at)'), [$utcFrom, $utcTo])
            ->orderBy('n.signed_at')->get(['n.*', 'u.name as provider_name']);

        $documents = self::table('patient_documents')
            ? DB::table('patient_documents')->where('patient_id', $client->id)->orderBy('category')->orderBy('title')->get(['title', 'category', 'expires_at', 'created_at'])
            : collect();

        return compact('client', 'diagnoses', 'family', 'plan', 'planHistory', 'meds', 'grid', 'exceptions', 'prnDoses', 'controlledLog',
            'careLogs', 'tasks', 'taskDays', 'incidents', 'providerNotes', 'documents', 'from', 'to');
    }

    /** The home's own binder: residents, staff and credentials, documents, incidents. */
    public static function home(Facility $facility, Carbon $from, Carbon $to): array
    {
        $utcFrom = $from->copy()->utc();
        $utcTo = $to->copy()->utc();
        $today = now(config('app.local_timezone'))->startOfDay();

        $residents = Client::withoutGlobalScopes()->where('facility_id', $facility->id)->orderBy('name')->get()
            ->map(function (Client $c) {
                $plan = CarePlan::activeFor($c->id);

                return (object) ['client' => $c, 'plan' => $plan, 'review' => $plan?->reviewState()];
            });

        $staff = User::where('facility_id', $facility->id)->whereIn('role', ['admin', 'caregiver'])->orderBy('role')->orderBy('name')->get();
        $credentials = self::table('staff_credentials')
            ? DB::table('staff_credentials')->where('facility_id', $facility->id)->orderBy('type')->get()->groupBy('user_id')
            : collect();
        $staffRows = $staff->map(fn ($u) => (object) [
            'user' => $u,
            'credentials' => collect($credentials->get($u->id, []))->map(function ($c) use ($today) {
                $exp = $c->expires_on ? Carbon::parse($c->expires_on) : null;
                $c->state = ! $exp ? 'no_expiry' : ($exp->lt($today) ? 'expired' : ($exp->lte($today->copy()->addDays(30)) ? 'expiring' : 'valid'));

                return $c;
            }),
        ]);

        $documents = self::table('compliance_documents')
            ? DB::table('compliance_documents')->where('facility_id', $facility->id)->whereNull('client_id')->orderBy('category')->orderBy('title')->get()
            : collect();

        $readiness = self::table('facility_readiness_items')
            ? DB::table('facility_readiness_items')->where('facility_id', $facility->id)->orderBy('category')->orderBy('title')->get()
            : collect();

        $incidents = DB::table('incident_reports as i')->leftJoin('clients as c', 'c.id', '=', 'i.client_id')
            ->where('i.facility_id', $facility->id)
            ->where(fn ($q) => $q->whereBetween('i.incident_datetime', [$utcFrom, $utcTo])
                ->orWhere(fn ($q) => $q->whereNull('i.incident_datetime')->whereBetween('i.created_at', [$utcFrom, $utcTo])))
            ->orderBy('i.incident_datetime')->get(['i.*', 'c.name as client_name']);

        $alerts = DB::table('alerts')->where('facility_id', $facility->id)
            ->whereIn('type', ['late_visit', 'missed_med', 'care_refused', 'evv_location'])
            ->whereBetween('created_at', [$utcFrom, $utcTo])
            ->selectRaw('type, count(*) as n')->groupBy('type')->pluck('n', 'type');

        $refusals = self::table('care_task_checks')
            ? DB::table('care_task_checks')->where('facility_id', $facility->id)->where('status', 'refused')
                ->whereBetween('care_date', [$from->toDateString(), $to->toDateString()])->count()
            : 0;

        return compact('facility', 'residents', 'staffRows', 'documents', 'readiness', 'incidents', 'alerts', 'refusals', 'from', 'to');
    }

    /** HIPAA: record who downloaded which binder. */
    public static function audit(string $what, ?Client $client, Carbon $from, Carbon $to): void
    {
        try {
            $u = auth()->user();
            AuditLog::forceCreate([
                'user_id' => $u?->id, 'user_name' => $u?->name, 'user_role' => $u?->role,
                'action' => 'inspection_binder_download', 'target_type' => $what,
                'target_id' => $client?->id, 'client_id' => $client?->id, 'client_name' => $client?->name,
                'description' => 'Downloaded inspection binder (' . $from->toDateString() . ' to ' . $to->toDateString() . ')',
                'meta' => json_encode(['facility_id' => $client?->facility_id ?? Tenant::selectedFacilityId($u)]),
                'ip_address' => request()->ip(), 'user_agent' => substr((string) request()->userAgent(), 0, 250),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
