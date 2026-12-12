<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Missed-care alerts: each home's settings (med pass times, how late is
 * late, who gets a text) and a log so the same problem is only sent once.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('facilities', 'care_settings')) {
            Schema::table('facilities', function (Blueprint $table) {
                $table->json('care_settings')->nullable();
            });
        }

        if (! Schema::hasTable('care_watch_flags')) {
            Schema::create('care_watch_flags', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('facility_id')->index();
                $table->string('kind', 30);              // late_visit, missed_med
                $table->string('ref_key', 120)->unique(); // what was flagged, so it is flagged once
                $table->unsignedBigInteger('alert_id')->nullable();
                $table->boolean('texted')->default(false);
                $table->boolean('emailed')->default(false);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('care_watch_flags');
        if (Schema::hasColumn('facilities', 'care_settings')) {
            Schema::table('facilities', fn (Blueprint $t) => $t->dropColumn('care_settings'));
        }
    }
};
