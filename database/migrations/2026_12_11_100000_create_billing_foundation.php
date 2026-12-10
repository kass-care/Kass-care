<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Real billing foundation. Add-only: nothing is removed or changed.
 * - patient_insurances: who pays for a patient's care (primary/secondary)
 * - users: the provider's billing identity (NPI, taxonomy, Tax ID, address, fees)
 * - claims: which insurance was billed, billed and paid amounts, payment details,
 *   and how many times a denied claim was fixed and resent
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('patient_insurances')) {
            Schema::create('patient_insurances', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('client_id')->index();
                $table->string('priority', 20)->default('primary');      // primary | secondary
                $table->string('plan_type', 30)->default('medicaid');     // medicaid | medicare | medicare_advantage | commercial | other
                $table->string('payer_name');
                $table->string('payer_id', 40)->nullable();               // the clearinghouse payer ID
                $table->string('member_id', 60);
                $table->string('group_number', 60)->nullable();
                $table->string('subscriber_relationship', 20)->default('self'); // self | spouse | child | other
                $table->string('subscriber_name')->nullable();
                $table->date('subscriber_dob')->nullable();
                $table->date('effective_date')->nullable();
                $table->date('end_date')->nullable();
                $table->boolean('is_active')->default(true);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        $userColumns = [
            'npi' => fn (Blueprint $t) => $t->string('npi', 10)->nullable(),
            'taxonomy_code' => fn (Blueprint $t) => $t->string('taxonomy_code', 10)->nullable(),
            'tax_id' => fn (Blueprint $t) => $t->text('tax_id')->nullable(),            // stored encrypted
            'billing_name' => fn (Blueprint $t) => $t->string('billing_name')->nullable(),
            'billing_address' => fn (Blueprint $t) => $t->string('billing_address')->nullable(),
            'billing_city' => fn (Blueprint $t) => $t->string('billing_city', 80)->nullable(),
            'billing_state' => fn (Blueprint $t) => $t->string('billing_state', 2)->nullable(),
            'billing_zip' => fn (Blueprint $t) => $t->string('billing_zip', 10)->nullable(),
            'fee_schedule' => fn (Blueprint $t) => $t->json('fee_schedule')->nullable(),
        ];
        foreach ($userColumns as $name => $add) {
            if (! Schema::hasColumn('users', $name)) {
                Schema::table('users', fn (Blueprint $t) => $add($t));
            }
        }

        $claimColumns = [
            'patient_insurance_id' => fn (Blueprint $t) => $t->unsignedBigInteger('patient_insurance_id')->nullable(),
            'payer_name' => fn (Blueprint $t) => $t->string('payer_name')->nullable(),
            'member_id' => fn (Blueprint $t) => $t->string('member_id', 60)->nullable(),
            'billed_amount' => fn (Blueprint $t) => $t->decimal('billed_amount', 10, 2)->nullable(),
            'paid_amount' => fn (Blueprint $t) => $t->decimal('paid_amount', 10, 2)->nullable(),
            'adjustment_amount' => fn (Blueprint $t) => $t->decimal('adjustment_amount', 10, 2)->nullable(),
            'patient_responsibility' => fn (Blueprint $t) => $t->decimal('patient_responsibility', 10, 2)->nullable(),
            'payment_reference' => fn (Blueprint $t) => $t->string('payment_reference', 80)->nullable(),
            'payment_date' => fn (Blueprint $t) => $t->date('payment_date')->nullable(),
            'resubmission_count' => fn (Blueprint $t) => $t->unsignedSmallInteger('resubmission_count')->default(0),
        ];
        foreach ($claimColumns as $name => $add) {
            if (! Schema::hasColumn('claims', $name)) {
                Schema::table('claims', fn (Blueprint $t) => $add($t));
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_insurances');
        // User and claim columns are kept on purpose: removing them could lose billing history.
    }
};
