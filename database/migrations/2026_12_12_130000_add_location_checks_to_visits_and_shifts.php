<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $cols = [
        'visits' => ['check_in', 'check_out'],
        'shifts' => ['clock_in', 'clock_out'],
    ];

    public function up(): void
    {
        foreach ($this->cols as $tableName => $prefixes) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName, $prefixes) {
                foreach ($prefixes as $p) {
                    if (! Schema::hasColumn($tableName, "{$p}_location_status")) {
                        $table->string("{$p}_location_status", 20)->nullable();
                    }
                    if (! Schema::hasColumn($tableName, "{$p}_distance_m")) {
                        $table->integer("{$p}_distance_m")->nullable();
                    }
                }
            });
        }
    }

    public function down(): void
    {
        foreach ($this->cols as $tableName => $prefixes) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName, $prefixes) {
                foreach ($prefixes as $p) {
                    foreach (["{$p}_location_status", "{$p}_distance_m"] as $c) {
                        if (Schema::hasColumn($tableName, $c)) {
                            $table->dropColumn($c);
                        }
                    }
                }
            });
        }
    }
};
