<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Billing safety fields.
 * - claims: why a claim was denied, the payer's message, whether it was a TEST
 *   claim (not sent to insurance), and how the provider chose the visit level.
 * - facilities: the place-of-service code for visits there.
 * Only adds columns; nothing is deleted or changed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('claims', function (Blueprint $table) {
            if (! Schema::hasColumn('claims', 'denial_reason')) {
                $table->string('denial_reason')->nullable();
            }
            if (! Schema::hasColumn('claims', 'payer_message')) {
                $table->text('payer_message')->nullable();
            }
            if (! Schema::hasColumn('claims', 'is_test')) {
                $table->boolean('is_test')->default(false);
            }
            if (! Schema::hasColumn('claims', 'patient_type')) {
                $table->string('patient_type')->nullable();
            }
            if (! Schema::hasColumn('claims', 'mdm_level')) {
                $table->string('mdm_level')->nullable();
            }
        });

        Schema::table('facilities', function (Blueprint $table) {
            if (! Schema::hasColumn('facilities', 'place_of_service')) {
                $table->string('place_of_service', 4)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('claims', function (Blueprint $table) {
            foreach (['denial_reason', 'payer_message', 'is_test', 'patient_type', 'mdm_level'] as $column) {
                if (Schema::hasColumn('claims', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('facilities', function (Blueprint $table) {
            if (Schema::hasColumn('facilities', 'place_of_service')) {
                $table->dropColumn('place_of_service');
            }
        });
    }
};
