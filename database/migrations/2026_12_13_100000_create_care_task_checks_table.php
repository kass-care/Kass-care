<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Care task checklist: each time a caregiver marks a care-plan task
 * (done, refused, not needed today). Rows are never edited, so the
 * history is kept for inspections.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('care_task_checks')) {
            Schema::create('care_task_checks', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('facility_id')->index();
                $table->unsignedBigInteger('client_id')->index();
                $table->unsignedBigInteger('care_plan_id')->nullable();
                $table->string('section_key', 40);
                $table->string('task_label', 160);
                $table->date('care_date')->index();
                $table->string('status', 20); // done, refused, not_needed
                $table->string('note', 500)->nullable();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->unsignedBigInteger('visit_id')->nullable();
                $table->timestamp('checked_at')->nullable();
                $table->timestamps();
                $table->index(['client_id', 'care_date']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('care_task_checks');
    }
};
