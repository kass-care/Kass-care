<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * The activity log (App\Support\AuditLogger -> App\Models\Activity) writes
 * user, target and patient details into audit_logs, but no migration ever
 * added those columns. Add whichever are missing. Add-only.
 */
return new class extends Migration
{
    private array $columns = [
        'user_id' => 'unsignedBigInteger',
        'user_name' => 'string',
        'user_role' => 'string',
        'action' => 'string',
        'target_type' => 'string',
        'target_id' => 'unsignedBigInteger',
        'client_id' => 'unsignedBigInteger',
        'client_name' => 'string',
        'description' => 'text',
        'meta' => 'json',
        'ip_address' => 'string',
        'user_agent' => 'text',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('audit_logs')) {
            Schema::create('audit_logs', function (Blueprint $table) {
                $table->id();
                $table->timestamps();
            });
        }

        foreach ($this->columns as $name => $type) {
            if (! Schema::hasColumn('audit_logs', $name)) {
                Schema::table('audit_logs', function (Blueprint $table) use ($name, $type) {
                    $table->{$type}($name)->nullable();
                });
            }
        }
    }

    public function down(): void
    {
        // Left in place on purpose: removing columns could lose activity history.
    }
};
