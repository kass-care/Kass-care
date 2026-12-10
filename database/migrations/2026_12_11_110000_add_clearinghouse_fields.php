<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Clearinghouse connection (Claim.MD). Add-only.
 * - patient_insurances: policy holder address and sex (needed on claims) and
 *   the last coverage-check result
 * - claims: the clearinghouse's latest status/message and the payer's claim number
 * - integration_states: small key/value store for sync cursors (last response/ERA id)
 */
return new class extends Migration
{
    public function up(): void
    {
        $insurance = [
            'subscriber_address' => fn (Blueprint $t) => $t->string('subscriber_address')->nullable(),
            'subscriber_city' => fn (Blueprint $t) => $t->string('subscriber_city', 80)->nullable(),
            'subscriber_state' => fn (Blueprint $t) => $t->string('subscriber_state', 2)->nullable(),
            'subscriber_zip' => fn (Blueprint $t) => $t->string('subscriber_zip', 10)->nullable(),
            'subscriber_sex' => fn (Blueprint $t) => $t->string('subscriber_sex', 1)->nullable(),
            'eligibility_checked_at' => fn (Blueprint $t) => $t->timestamp('eligibility_checked_at')->nullable(),
            'eligibility_status' => fn (Blueprint $t) => $t->string('eligibility_status', 20)->nullable(),
            'eligibility_summary' => fn (Blueprint $t) => $t->text('eligibility_summary')->nullable(),
        ];
        if (Schema::hasTable('patient_insurances')) {
            foreach ($insurance as $name => $add) {
                if (! Schema::hasColumn('patient_insurances', $name)) {
                    Schema::table('patient_insurances', fn (Blueprint $t) => $add($t));
                }
            }
        }

        $claims = [
            'clearinghouse_status' => fn (Blueprint $t) => $t->string('clearinghouse_status', 20)->nullable(),
            'clearinghouse_message' => fn (Blueprint $t) => $t->text('clearinghouse_message')->nullable(),
            'payer_claim_number' => fn (Blueprint $t) => $t->string('payer_claim_number', 60)->nullable(),
        ];
        foreach ($claims as $name => $add) {
            if (! Schema::hasColumn('claims', $name)) {
                Schema::table('claims', fn (Blueprint $t) => $add($t));
            }
        }

        if (! Schema::hasTable('integration_states')) {
            Schema::create('integration_states', function (Blueprint $table) {
                $table->string('key', 80)->primary();
                $table->text('value')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_states');
    }
};
