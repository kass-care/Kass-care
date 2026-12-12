<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Owners who run more than one home: extra homes they own beyond their first. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('facility_owners')) {
            Schema::create('facility_owners', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->unsignedBigInteger('facility_id')->index();
                $table->timestamps();
                $table->unique(['user_id', 'facility_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('facility_owners');
    }
};
