<?php

namespace App\Console\Commands;

use App\Models\Alert;
use App\Models\Client;
use App\Models\EmarAdministration;
use App\Models\Facility;
use App\Models\Medication;
use App\Models\Visit;
use App\Notifications\CareNeedsAttention;
use App\Support\CareWatchSettings;
use App\Support\Sms;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Runs every 5 minutes. Finds today's visits that nobody checked in to,
 * and medication doses that were due but not signed. Each problem gets
 * one alert in the app; the owner gets one email (and text) per run that
 * says how many — never names or health details.
 */
class CareWatch extends Command
{
    protected $signature = 'kasscare:care-watch {--facility= : Only check this home} {--dry : Show what would be flagged without saving or sending}';

    protected $description = 'Flag late visits and missed medication doses, and tell the home owner';

    public function handle(): int
    {
        $tz = config('app.local_timezone');
        $now = now($tz);
        $today = $now->toDateString();

        $facilities = Facility::query()
            ->when($this->option('facility'), fn ($q, $id) => $q->whereKey($id))
            ->whereIn('subscription_status', ['active', 'trialing'])
            ->get();

        foreach ($facilities as $facility) {
            $s = CareWatchSettings::for($facility);
            if (! $s['enabled']) {
                continue;
            }

            $late = $this->lateVisits($facility, $s, $now, $today);
            $missed = $this->missedMeds($facility, $s, $now, $today);
            // In-app only (not urgent enough for a text): PRN follow-ups nobody answered, and refills due.
            $this->prnFollowups($facility);
            $this->refills($facility, $now);
            $this->pharmacyLate($facility, $now);

            if (! $late && ! $missed) {
                continue;
            }
            $this->line("{$facility->name}: {$late} late visit(s), {$missed} missed dose(s)");
            if ($this->option('dry')) {
                continue;
            }

            $text = CareNeedsAttention::summary($facility->name, $late, $missed);
            $emailed = false;
            if ($s['emails']) {
                $owners = $facility->ownerUsers();
                try {
                    if ($owners->isNotEmpty()) {
                        Notification::send($owners, new CareNeedsAttention($facility->name, $late, $missed));
                        $emailed = true;
                    }
                    if ($s['alert_email'] && ! $owners->contains('email', $s['alert_email'])) {
                        Notification::route('mail', $s['alert_email'])->notify(new CareNeedsAttention($facility->name, $late, $missed));
                        $emailed = true;
                    }
                } catch (\Throwable $e) {
                    report($e);
                }
            }
            $texted = $s['texts'] && $s['alert_phone'] ? Sms::send($s['alert_phone'], $text) : false;

            DB::table('care_watch_flags')->where('facility_id', $facility->id)
                ->where('created_at', '>=', now()->subMinutes(10))->where('emailed', false)
                ->update(['emailed' => $emailed, 'texted' => $texted]);
        }

        return self::SUCCESS;
    }

    /** Count new late visits (and create their alerts). */
    private function lateVisits(Facility $facility, array $s, Carbon $now, string $today): int
    {
        $visits = Visit::withoutGlobalScopes()
            ->where('facility_id', $facility->id)
            ->whereDate('visit_date', $today)
            ->whereNotNull('scheduled_start')
            ->whereNull('check_in_time')
            ->where(fn ($q) => $q->whereNull('status')->orWhereNotIn('status', ['completed', 'cancelled', 'canceled', 'in_progress', 'missed']))
            ->get();

        $count = 0;
        foreach ($visits as $v) {
            $start = Carbon::parse($today . ' ' . substr((string) $v->scheduled_start, 0, 5), config('app.local_timezone'));
            if ($now->lt($start->copy()->addMinutes($s['late_minutes']))) {
                continue;
            }
            $client = Client::withoutGlobalScopes()->find($v->client_id);
            $caregiver = $v->caregiver_id ? \App\Models\User::find($v->caregiver_id) : null;
            $count += $this->flag($facility, 'late_visit', "late_visit:{$v->id}", [
                'visit_id' => $v->id,
                'client_id' => $v->client_id,
                'severity' => 'high',
                'title' => 'No check-in: visit to ' . ($client?->name ?? 'a client') . ' at ' . $start->format('g:i A'),
                'message' => ($caregiver?->name ?? 'The caregiver') . ' has not checked in for the ' . $start->format('g:i A') . ' visit to ' . ($client?->name ?? 'this client') . '. Call the caregiver, or send someone else.',
            ]);
        }

        return $count;
    }

    /** Count new missed doses (and create their alerts). */
    private function missedMeds(Facility $facility, array $s, Carbon $now, string $today): int
    {
        // A home that keeps paper MARs would otherwise get an alert for every dose.
        $usesEmar = EmarAdministration::where('facility_id', $facility->id)
            ->whereDate('scheduled_date', '>=', $now->copy()->subDays(config('care_watch.emar_active_days'))->toDateString())
            ->exists();
        if (! $usesEmar) {
            return 0;
        }

        $clientIds = Client::withoutGlobalScopes()->current()->where('facility_id', $facility->id)->pluck('name', 'id');
        if ($clientIds->isEmpty()) {
            return 0;
        }

        $meds = Medication::withoutGlobalScopes()->whereIn('client_id', $clientIds->keys())
            ->where('status', 'active')
            ->where(fn ($q) => $q->whereNull('is_prn')->orWhere('is_prn', false))
            ->where(fn ($q) => $q->whereNull('start_date')->orWhereDate('start_date', '<=', $today))
            ->where(fn ($q) => $q->whereNull('end_date')->orWhereDate('end_date', '>=', $today))
            ->get();

        $signed = EmarAdministration::where('facility_id', $facility->id)->whereDate('scheduled_date', $today)->get()
            ->map(fn ($r) => $r->medication_id . '|' . $r->scheduled_time)->flip();

        $count = 0;
        foreach ($meds as $m) {
            $slots = is_array($m->emar_times) && $m->emar_times ? $m->emar_times : ['Morning'];
            foreach ($slots as $slot) {
                $at = $s['med_times'][$slot] ?? null;
                if (! $at || isset($signed[$m->id . '|' . $slot])) {
                    continue;
                }
                $due = Carbon::parse($today . ' ' . $at, config('app.local_timezone'));
                if ($now->lt($due->copy()->addMinutes($s['med_grace_minutes']))) {
                    continue;
                }
                $name = $clientIds[$m->client_id] ?? 'a resident';
                $count += $this->flag($facility, 'missed_med', "missed_med:{$m->id}:{$today}:{$slot}", [
                    'client_id' => $m->client_id,
                    'severity' => 'high',
                    'title' => "Medication not signed: {$name}, {$slot}",
                    'message' => "{$m->medication_name} " . ($m->dose ? "({$m->dose}) " : '') . "for {$name} was due at " . $due->format('g:i A') . " ({$slot}) and is not signed on the eMAR. Check whether it was given and record it.",
                ]);
            }
        }

        return $count;
    }

    /** As-needed doses given more than an hour past their follow-up time with no "did it work?" answer. */
    private function prnFollowups(Facility $facility): void
    {
        $rows = EmarAdministration::where('facility_id', $facility->id)->where('scheduled_time', 'PRN')->where('status', 'given')
            ->whereNull('prn_effect')->whereNotNull('prn_followup_due_at')
            ->where('prn_followup_due_at', '<=', now()->subHour())->where('prn_followup_due_at', '>=', now()->subDays(2))
            ->get();
        foreach ($rows as $r) {
            $med = Medication::withoutGlobalScopes()->find($r->medication_id);
            $name = Client::withoutGlobalScopes()->whereKey($r->client_id)->value('name') ?? 'a resident';
            $this->flag($facility, 'prn_followup', "prn_followup:{$r->id}", [
                'client_id' => $r->client_id,
                'severity' => 'medium',
                'title' => "No follow-up: as-needed {$med?->medication_name} for {$name}",
                'message' => "{$med?->medication_name} was given at " . $r->administered_at?->timezone(config('app.local_timezone'))->format('g:i A')
                    . ($r->prn_reason ? " for: {$r->prn_reason}" : '') . '. Nobody recorded whether it worked. Ask the caregiver to check on the resident.',
            ]);
        }
    }

    /** Medicines running low: one alert per medicine per week. */
    private function refills(Facility $facility, Carbon $now): void
    {
        $clients = Client::withoutGlobalScopes()->current()->where('facility_id', $facility->id)->pluck('name', 'id');
        $meds = Medication::withoutGlobalScopes()->whereIn('client_id', $clients->keys())->where('status', 'active')->whereNotNull('stock_on_hand')->get();
        foreach ($meds as $m) {
            if (! \App\Support\MedStock::needsRefill($m)) {
                continue;
            }
            // Already ordered? Then the pharmacy order is being followed instead.
            if (\Illuminate\Support\Facades\Schema::hasColumn('pharmacy_orders', 'medication_id')
                && \App\Models\PharmacyOrder::where('medication_id', $m->id)->whereNotIn('status', ['completed', 'cancelled', 'declined'])->exists()) {
                continue;
            }
            $days = \App\Support\MedStock::daysLeft($m);
            $this->flag($facility, 'refill_due', "refill:{$m->id}:" . $now->format('o-W'), [
                'client_id' => $m->client_id,
                'severity' => (int) $m->stock_on_hand <= 0 ? 'high' : 'medium',
                'title' => "Refill needed: {$m->medication_name} for " . ($clients[$m->client_id] ?? 'a resident'),
                'message' => "{$m->stock_on_hand} left" . ($days !== null ? " (about {$days} days)" : '') . '. Tap "Request refill" under Medicine stock or Pharmacy.',
            ]);
        }
    }

    /** Pharmacy orders that stopped moving: the provider has not signed, the pharmacy has not answered, or nobody checked it in. */
    private function pharmacyLate(Facility $facility, Carbon $now): void
    {
        if (! \Illuminate\Support\Facades\Schema::hasColumn('pharmacy_orders', 'facility_id')) {
            return;
        }
        $rules = [
            'requested' => [24, 'the provider has not answered the request for a day'],
            'pending' => [24, 'signed but not sent to the pharmacy yet'],
            'sent' => [48, 'the pharmacy has not answered for 2 days — please call them'],
            'filled' => [48, 'filled 2 days ago but not delivered yet'],
            'delivered' => [24, 'delivered but not checked in at the home'],
        ];
        $orders = \App\Models\PharmacyOrder::where('facility_id', $facility->id)->whereIn('status', array_keys($rules))->get();
        foreach ($orders as $o) {
            [$hours, $why] = $rules[$o->status];
            if ($o->updated_at->gt($now->copy()->subHours($hours))) {
                continue;
            }
            $this->flag($facility, 'pharmacy_late', "rx:{$o->id}:{$o->status}", [
                'client_id' => $o->client_id,
                'provider_id' => $o->provider_id,
                'severity' => $o->status === 'delivered' ? 'low' : 'medium',
                'title' => "Pharmacy {$o->rxNumber()} is stuck: {$o->medication_name}",
                'message' => ucfirst($why) . '. Open Pharmacy to follow up.',
            ]);
        }
    }

    /** One alert per problem: returns 1 if new, 0 if it was already flagged. */
    private function flag(Facility $facility, string $kind, string $key, array $alert): int
    {
        if (DB::table('care_watch_flags')->where('ref_key', $key)->exists()) {
            return 0;
        }
        if ($this->option('dry')) {
            return 1;
        }

        $created = Alert::withoutGlobalScopes()->forceCreate(array_merge([
            'organization_id' => $facility->organization_id ?: 1,
            'facility_id' => $facility->id,
            'type' => $kind,
            'resolved' => false,
        ], $alert));

        $inserted = DB::table('care_watch_flags')->insertOrIgnore([
            'facility_id' => $facility->id,
            'kind' => $kind,
            'ref_key' => $key,
            'alert_id' => $created->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $inserted ? 1 : 0;
    }
}
