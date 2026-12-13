<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Health records must be kept (HIPAA and Washington rules ask for years).
 * Deleting a resident, a person, a visit or a home in the database would
 * also erase their linked records, so these checks stop a delete when
 * there is anything worth keeping. Close or deactivate instead.
 */
class RecordGuard
{
    /** @param array<string, string> $checks table => column */
    private static function first(array $checks, int $id): ?string
    {
        foreach ($checks as $table => $column) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, $column)
                && DB::table($table)->where($column, $id)->exists()) {
                return str_replace('_', ' ', $table);
            }
        }

        return null;
    }

    public static function clientBlocker(int $id): ?string
    {
        return self::first(['visits' => 'client_id', 'medications' => 'client_id', 'emar_administrations' => 'client_id',
            'care_plans' => 'client_id', 'incident_reports' => 'client_id', 'provider_notes' => 'client_id',
            'care_task_checks' => 'client_id', 'invoices' => 'client_id', 'labs' => 'client_id'], $id);
    }

    public static function userBlocker(int $id): ?string
    {
        return self::first(['medications' => 'prescribed_by', 'visits' => 'caregiver_id', 'emar_administrations' => 'caregiver_id',
            'provider_notes' => 'provider_id', 'incident_reports' => 'reported_by', 'care_task_checks' => 'user_id',
            'shifts' => 'caregiver_id', 'pharmacy_orders' => 'provider_id'], $id);
    }

    public static function visitBlocker(int $id): ?string
    {
        return self::first(['care_logs' => 'visit_id', 'care_notes' => 'visit_id'], $id);
    }

    public static function facilityBlocker(int $id): ?string
    {
        return self::first(['clients' => 'facility_id', 'emar_administrations' => 'facility_id', 'incident_reports' => 'facility_id',
            'invoices' => 'facility_id', 'compliance_documents' => 'facility_id'], $id);
    }
}
