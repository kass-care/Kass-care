<?php

namespace App\Services;

use App\Models\Facility;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Looks at every facility and lists, in plain words, what is wrong.
 * Each problem is "red" (staff are blocked or something is broken) or
 * "amber" (needs a look soon). No problems = "green".
 *
 * All counts are fetched in a few grouped queries, not one per facility.
 */
class FacilityHealth
{
    /**
     * @return array<int, array{status: string, issues: array<int, array{level: string, text: string}>, stats: array}>
     *         keyed by facility id
     */
    public function forFacilities(Collection $facilities): array
    {
        $ids = $facilities->pluck('id')->all();
        if (empty($ids)) {
            return [];
        }

        $admins = $this->countBy('users', 'facility_id', $ids, fn ($q) => $q->where('role', 'admin'));
        $caregivers = $this->countBy('users', 'facility_id', $ids, fn ($q) => $q->where('role', 'caregiver'));
        $patients = $this->countBy('clients', 'facility_id', $ids);
        $providers = $this->countBy('facility_provider', 'facility_id', $ids);
        $missed = $this->countBy('visits', 'facility_id', $ids, fn ($q) => $q
            ->where('status', 'missed')
            ->where('updated_at', '>=', now()->subDays(14)));
        $recentVisits = $this->countBy('visits', 'facility_id', $ids, fn ($q) => $q
            ->where('created_at', '>=', now()->subDays(30)));
        $expiredDocs = Schema::hasTable('compliance_documents')
            ? $this->countBy('compliance_documents', 'facility_id', $ids, fn ($q) => $q
                ->whereNotNull('expires_at')
                ->whereDate('expires_at', '<', now()))
            : [];

        $result = [];

        foreach ($facilities as $facility) {
            $id = $facility->id;
            $stats = [
                'admins' => $admins[$id] ?? 0,
                'caregivers' => $caregivers[$id] ?? 0,
                'patients' => $patients[$id] ?? 0,
                'providers' => $providers[$id] ?? 0,
                'missed_visits_14d' => $missed[$id] ?? 0,
                'visits_30d' => $recentVisits[$id] ?? 0,
                'expired_documents' => $expiredDocs[$id] ?? 0,
            ];

            $issues = $this->issues($facility, $stats);
            $status = collect($issues)->contains('level', 'red')
                ? 'red'
                : (empty($issues) ? 'green' : 'amber');

            $result[$id] = compact('status', 'issues', 'stats');
        }

        return $result;
    }

    public function forFacility(Facility $facility): array
    {
        return $this->forFacilities(collect([$facility]))[$facility->id];
    }

    private function issues(Facility $facility, array $stats): array
    {
        $issues = [];
        $status = $facility->subscription_status ?? 'inactive';

        if (\App\Support\SpamGuard::looksLikeSpamText($facility->name)
            || \App\Support\SpamGuard::looksLikeSpamText($facility->contact_person)) {
            $issues[] = ['level' => 'red', 'text' => 'Looks like a FAKE sign-up by a spam robot (web link in the name). Delete it.'];
        }

        if ($facility->is_active === false) {
            $issues[] = ['level' => 'red', 'text' => 'Facility is switched off.'];
        }

        if (! in_array($status, ['active', 'trialing'], true)) {
            $label = str_replace('_', ' ', $status);
            $issues[] = ['level' => 'red', 'text' => "Subscription is {$label}, so staff are locked out of most screens."];
        } elseif ($status === 'trialing' && $facility->trial_ends_at && now()->greaterThan($facility->trial_ends_at)) {
            $issues[] = ['level' => 'amber', 'text' => 'Free trial ended on ' . $facility->trial_ends_at->format('M j, Y') . ' but billing was never started.'];
        }

        if ($stats['admins'] === 0) {
            $issues[] = ['level' => 'red', 'text' => 'No facility admin account, so nobody can manage this facility.'];
        }
        if ($stats['providers'] === 0) {
            $issues[] = ['level' => 'amber', 'text' => 'No provider linked yet.'];
        }
        if ($stats['missed_visits_14d'] > 0) {
            $issues[] = ['level' => 'amber', 'text' => $stats['missed_visits_14d'] . ' missed visit(s) in the last 14 days.'];
        }
        if ($stats['expired_documents'] > 0) {
            $issues[] = ['level' => 'amber', 'text' => $stats['expired_documents'] . ' expired compliance document(s).'];
        }
        if ($stats['patients'] > 0 && $stats['visits_30d'] === 0) {
            $issues[] = ['level' => 'amber', 'text' => 'No visits added in 30 days. The facility may be stuck or not using KassCare.'];
        }

        return $issues;
    }

    /**
     * Count rows per facility id in one query.
     */
    private function countBy(string $table, string $column, array $ids, ?callable $filter = null): array
    {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
            return [];
        }

        $query = DB::table($table)->whereIn($column, $ids);
        if ($filter) {
            $filter($query);
        }

        return $query->groupBy($column)
            ->select($column, DB::raw('count(*) as total'))
            ->pluck('total', $column)
            ->map(fn ($n) => (int) $n)
            ->all();
    }
}
