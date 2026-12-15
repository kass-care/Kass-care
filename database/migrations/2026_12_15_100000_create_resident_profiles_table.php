<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Admission details for each resident (one row per resident). The Kardex
 * that caregivers see is built from this, the care plan and the medicines.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('resident_profiles')) {
            return;
        }
        Schema::create('resident_profiles', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('client_id')->unique();
            $t->unsignedBigInteger('facility_id')->index();
            $t->date('admitted_at')->nullable();
            $t->string('admitted_from', 30)->nullable();
            $t->string('admitted_from_note', 200)->nullable();
            $t->string('preferred_name', 80)->nullable();
            $t->string('language', 60)->nullable();
            $t->string('code_status', 20)->nullable();
            $t->boolean('polst_on_file')->default(false);
            $t->text('advance_directive')->nullable();
            $t->string('legal_type', 20)->nullable();
            $t->string('legal_name', 120)->nullable();
            $t->string('legal_phone', 40)->nullable();
            $t->json('contacts')->nullable(); // [{name, relationship, phone, email}]
            $t->string('medicaid_id', 40)->nullable();
            $t->string('medicare_id', 40)->nullable();
            $t->string('insurance_name', 120)->nullable();
            $t->string('insurance_member_id', 60)->nullable();
            $t->string('diet', 20)->nullable();
            $t->string('texture', 20)->nullable();
            $t->string('liquids', 20)->nullable();
            $t->string('diet_notes', 300)->nullable();
            $t->string('mobility', 20)->nullable();
            $t->string('transfer', 20)->nullable();
            $t->string('fall_risk', 20)->nullable();
            $t->string('cognition', 20)->nullable();
            $t->string('continence', 20)->nullable();
            $t->string('aids', 200)->nullable(); // glasses, hearing aids, dentures
            $t->boolean('elopement_risk')->default(false);
            $t->text('behaviors')->nullable();
            $t->text('special_instructions')->nullable();
            $t->timestamp('meds_reconciled_at')->nullable();
            $t->unsignedBigInteger('meds_reconciled_by')->nullable();
            $t->string('meds_reconcile_note', 500)->nullable();
            $t->timestamp('admission_completed_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resident_profiles');
    }
};
