<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Claims "sent" by the old pretend clearinghouse got MOCK- numbers. They never
 * went to insurance, so mark them as TEST claims (kept, just labelled).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('claims', 'is_test') && Schema::hasColumn('claims', 'external_id')) {
            DB::table('claims')->where('external_id', 'like', 'MOCK-%')->update(['is_test' => true]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('claims', 'is_test') && Schema::hasColumn('claims', 'external_id')) {
            DB::table('claims')->where('external_id', 'like', 'MOCK-%')->update(['is_test' => false]);
        }
    }
};
