<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('care_plans')) {
            return;
        }
        Schema::create('care_plans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('client_id')->index();
            $table->unsignedBigInteger('facility_id')->nullable()->index();
            $table->unsignedInteger('version')->default(1);
            $table->string('status', 20)->default('draft');     // draft, active, archived
            $table->string('plan_type', 20)->default('full');   // preliminary (at move-in), full
            $table->date('move_in_date')->nullable();
            $table->date('effective_date')->nullable();
            $table->date('next_review_date')->nullable();
            $table->string('review_reason', 120)->nullable();   // annual, significant change, ...
            $table->string('medication_support', 30)->nullable(); // independent, assistance, administration
            $table->json('sections')->nullable();
            $table->text('resident_strengths')->nullable();
            $table->text('resident_goals')->nullable();
            $table->text('advance_directives')->nullable();
            $table->text('emergency_evacuation')->nullable();
            $table->text('other_notes')->nullable();
            $table->string('participants', 500)->nullable();
            $table->string('provider_signed_name', 120)->nullable();
            $table->timestamp('provider_signed_at')->nullable();
            $table->string('resident_signed_name', 120)->nullable();
            $table->string('resident_signed_relationship', 60)->nullable();
            $table->timestamp('resident_signed_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('care_plans');
    }
};
