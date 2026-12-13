<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Discharge: a resident who moved out or passed away leaves the daily
 * screens (eMAR, checklist, alerts) but every record is kept.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $t) {
            if (! Schema::hasColumn('clients', 'status')) {
                $t->string('status', 20)->nullable(); // null or 'active' = living here; discharged, deceased
            }
            if (! Schema::hasColumn('clients', 'discharged_at')) {
                $t->date('discharged_at')->nullable();
            }
            if (! Schema::hasColumn('clients', 'discharge_reason')) {
                $t->string('discharge_reason', 300)->nullable();
            }
        });
    }

    public function down(): void
    {
        foreach (['discharge_reason', 'discharged_at', 'status'] as $c) {
            if (Schema::hasColumn('clients', $c)) {
                Schema::table('clients', fn (Blueprint $t) => $t->dropColumn($c));
            }
        }
    }
};
