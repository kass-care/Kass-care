<?php

namespace App\Support;

use App\Models\Alert;
use App\Models\Client;
use App\Models\Facility;
use App\Models\Medication;
use Illuminate\Support\Facades\DB;

/**
 * Medicine stock: how many tablets (or doses) are on hand, when a refill is
 * needed, and the controlled-medicine log. Every change is written to
 * medication_stock_events and never edited, so the log can be shown to an
 * inspector or pharmacist.
 */
class MedStock
{
    public const TYPES = ['received' => 'Refill received', 'given' => 'Dose given', 'returned' => 'Dose not given (put back)', 'count' => 'Count', 'wasted' => 'Wasted / destroyed', 'adjust' => 'Stock set'];

    /** Change the stock and log it. Returns the new balance (null if the medicine is not tracked). */
    public static function record(Medication $med, string $type, int $change, array $extra = []): ?int
    {
        return DB::transaction(function () use ($med, $type, $change, $extra) {
            $m = Medication::whereKey($med->id)->lockForUpdate()->first();
            $tracked = $m->stock_on_hand !== null;
            if (! $tracked && in_array($type, ['given', 'returned'], true)) {
                return null; // not tracking this medicine
            }
            $balance = $type === 'adjust' || $type === 'count'
                ? (int) ($extra['counted'] ?? $change)
                : (int) $m->stock_on_hand + $change;
            $m->forceFill(['stock_on_hand' => $balance])->save();
            $med->stock_on_hand = $balance;

            $client = Client::withoutGlobalScopes()->find($m->client_id);
            DB::table('medication_stock_events')->insert([
                'facility_id' => $client?->facility_id ?? 0,
                'client_id' => $m->client_id,
                'medication_id' => $m->id,
                'type' => $type,
                'change' => $type === 'count' || $type === 'adjust' ? $balance - (int) ($extra['expected'] ?? $balance) : $change,
                'balance_after' => $balance,
                'expected' => $extra['expected'] ?? null,
                'counted' => $extra['counted'] ?? null,
                'user_id' => $extra['user_id'] ?? auth()->id(),
                'witness_name' => $extra['witness_name'] ?? null,
                'emar_administration_id' => $extra['emar_id'] ?? null,
                'note' => $extra['note'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $balance;
        });
    }

    /** Scheduled doses a day (PRN medicines have none). */
    public static function dailyUnits(Medication $m): int
    {
        if ($m->is_prn) {
            return 0;
        }
        $slots = array_filter((array) ($m->emar_times ?: ['Morning']), fn ($s) => $s !== 'PRN');

        return count($slots) * max(1, (int) $m->units_per_dose);
    }

    /** Days of medicine left, or null when unknown. */
    public static function daysLeft(Medication $m): ?int
    {
        if ($m->stock_on_hand === null) {
            return null;
        }
        $daily = self::dailyUnits($m);

        return $daily > 0 ? intdiv(max(0, (int) $m->stock_on_hand), $daily) : null;
    }

    public static function needsRefill(Medication $m): bool
    {
        $days = self::daysLeft($m);

        return $m->status === 'active' && $m->stock_on_hand !== null
            && (($days !== null && $days <= (int) ($m->refill_days ?: 7)) || (int) $m->stock_on_hand <= 0);
    }

    /** A controlled-medicine count. A difference raises an urgent alert for the owner. */
    public static function count(Medication $m, int $counted, ?string $witness, ?string $note): array
    {
        $expected = (int) ($m->stock_on_hand ?? $counted);
        self::record($m, 'count', 0, ['expected' => $expected, 'counted' => $counted, 'witness_name' => $witness, 'note' => $note]);
        $diff = $counted - $expected;
        if ($diff !== 0) {
            $client = Client::withoutGlobalScopes()->find($m->client_id);
            try {
                Alert::withoutGlobalScopes()->forceCreate([
                    'organization_id' => Facility::whereKey($client?->facility_id)->value('organization_id') ?: 1,
                    'facility_id' => $client?->facility_id,
                    'client_id' => $m->client_id,
                    'type' => 'count_discrepancy',
                    'severity' => 'high',
                    'title' => "Count does not match: {$m->medication_name} for " . ($client?->name ?? 'a resident'),
                    'message' => (auth()->user()?->name ?? 'Staff') . " counted {$counted}, but the record says {$expected} (" . ($diff > 0 ? '+' : '') . "{$diff})."
                        . ($witness ? " Witness: {$witness}." : '') . ($note ? " Note: {$note}" : '') . ' Investigate and record what happened.',
                    'resolved' => false,
                ]);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return ['expected' => $expected, 'counted' => $counted, 'difference' => $diff];
    }
}
