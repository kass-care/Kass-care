<?php

namespace App\Services;

use App\Models\Facility;
use App\Models\SupportLog;
use App\Models\User;
use App\Support\SpamGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Finds and safely removes fake sign-ups.
 * A facility can only be removed when it is EMPTY: no patients and no visits.
 * Real facilities with care data can never be deleted from here.
 */
class SpamFacilities
{
    public function looksLikeSpam(Facility $facility): bool
    {
        foreach ([$facility->name, $facility->contact_person, $facility->email] as $text) {
            if (SpamGuard::looksLikeSpamText($text)) {
                return true;
            }
        }

        return false;
    }

    public function isEmpty(Facility $facility): bool
    {
        $patients = Schema::hasTable('clients')
            ? DB::table('clients')->where('facility_id', $facility->id)->exists()
            : false;
        $visits = Schema::hasTable('visits')
            ? DB::table('visits')->where('facility_id', $facility->id)->exists()
            : false;

        return ! $patients && ! $visits;
    }

    /**
     * Remove an empty facility and the admin account(s) made with it.
     * Returns null when done, or the reason it was not removed.
     */
    public function deleteIfSafe(Facility $facility, string $why): ?string
    {
        if (! $this->isEmpty($facility)) {
            return 'it has patients or visits, so it is a real facility';
        }

        $name = $facility->name;
        $id = $facility->id;

        try {
            DB::transaction(function () use ($facility) {
                // Only the facility's own admin/caregiver logins; never providers or super admins.
                User::where('facility_id', $facility->id)
                    ->whereIn('role', ['admin', 'caregiver'])
                    ->delete();

                if (Schema::hasTable('facility_provider')) {
                    DB::table('facility_provider')->where('facility_id', $facility->id)->delete();
                }

                $facility->delete();
            });
        } catch (\Throwable $e) {
            report($e);

            return 'the database refused (other records still point to it)';
        }

        SupportLog::record(null, 'facility_deleted',
            'Deleted empty sign-up #' . $id . ' "' . mb_substr(strip_tags($name), 0, 80) . '". Reason: ' . $why);

        return null;
    }
}
