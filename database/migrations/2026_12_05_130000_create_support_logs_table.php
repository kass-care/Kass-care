<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Support log: every fix the super admin makes for a facility, and every
 * support note, with who did it and when. Add-only; nothing else changes.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('support_logs')) {
            return;
        }

        Schema::create('support_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('facility_id')->nullable()->index();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('action', 60);
            $table->text('details')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_logs');
    }
};
