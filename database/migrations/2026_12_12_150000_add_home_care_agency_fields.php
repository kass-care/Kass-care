<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Home care agencies: clients live in their own homes, and Medicaid visits need EVV details. */
return new class extends Migration
{
    private function add(string $table, string $column, callable $def): void
    {
        if (! Schema::hasColumn($table, $column)) {
            Schema::table($table, fn (Blueprint $t) => $def($t));
        }
    }

    public function up(): void
    {
        $this->add('facilities', 'kind', fn ($t) => $t->string('kind', 20)->default('facility'));    // facility | agency
        $this->add('clients', 'city', fn ($t) => $t->string('city', 120)->nullable());
        $this->add('clients', 'state', fn ($t) => $t->string('state', 2)->nullable());
        $this->add('clients', 'zip', fn ($t) => $t->string('zip', 10)->nullable());
        $this->add('clients', 'home_latitude', fn ($t) => $t->decimal('home_latitude', 10, 7)->nullable());
        $this->add('clients', 'home_longitude', fn ($t) => $t->decimal('home_longitude', 10, 7)->nullable());
        $this->add('clients', 'medicaid_id', fn ($t) => $t->string('medicaid_id', 40)->nullable());   // ProviderOne client ID
        $this->add('clients', 'home_notes', fn ($t) => $t->string('home_notes', 500)->nullable());    // door code hints, parking, pets
        $this->add('users', 'providerone_id', fn ($t) => $t->string('providerone_id', 40)->nullable());
        $this->add('visits', 'service_code', fn ($t) => $t->string('service_code', 20)->nullable());
        $this->add('visits', 'scheduled_start', fn ($t) => $t->time('scheduled_start')->nullable());
        $this->add('visits', 'scheduled_end', fn ($t) => $t->time('scheduled_end')->nullable());
    }

    public function down(): void
    {
        foreach ([
            'facilities' => ['kind'],
            'clients' => ['city', 'state', 'zip', 'home_latitude', 'home_longitude', 'medicaid_id', 'home_notes'],
            'users' => ['providerone_id'],
            'visits' => ['service_code', 'scheduled_start', 'scheduled_end'],
        ] as $table => $cols) {
            foreach ($cols as $c) {
                if (Schema::hasColumn($table, $c)) {
                    Schema::table($table, fn (Blueprint $t) => $t->dropColumn($c));
                }
            }
        }
    }
};
