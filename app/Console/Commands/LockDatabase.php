<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Supabase also opens a public web API (PostgREST) to every table in the
 * "public" schema. KassCare never uses it: the app talks to Postgres directly,
 * as the owner of the tables, which Row-Level Security does not block.
 *
 * This command closes that side door:
 *  - turns Row-Level Security ON for every table (with no rules = API sees nothing),
 *  - takes away every right the API roles (anon, authenticated) have,
 *  - and does the same for tables created later.
 * Safe to run again and again. Runs after every migration and in the daily health check.
 */
class LockDatabase extends Command
{
    protected $signature = 'kasscare:lock-database {--check : Only report, change nothing}';

    protected $description = 'Close the Supabase public API: enable Row-Level Security on every table and revoke anon/authenticated access';

    public function handle(): int
    {
        $result = self::lock($this->option('check'));
        if ($result === null) {
            $this->info('Not a PostgreSQL database: nothing to do.');

            return self::SUCCESS;
        }
        foreach ($result['fixed'] as $t) {
            $this->line(($this->option('check') ? 'OPEN: ' : 'Locked: ') . $t);
        }
        foreach ($result['failed'] as $t => $why) {
            $this->error("Could not lock {$t}: {$why}");
        }
        $this->info($this->option('check')
            ? count($result['fixed']) . ' table(s) still open.'
            : 'Done. ' . count($result['fixed']) . ' table(s) locked now; every table has Row-Level Security on.');
        if ($result['api_roles']) {
            $this->info('Public API roles (' . implode(', ', $result['api_roles']) . ') have no access to KassCare tables.');
        }

        return $result['failed'] ? self::FAILURE : self::SUCCESS;
    }

    /** @return array{fixed: string[], failed: array<string,string>, api_roles: string[]}|null */
    public static function lock(bool $checkOnly = false): ?array
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return null;
        }
        $open = collect(DB::select("SELECT c.relname AS name FROM pg_class c JOIN pg_namespace n ON n.oid = c.relnamespace
            WHERE n.nspname = 'public' AND c.relkind IN ('r', 'p') AND NOT c.relrowsecurity ORDER BY 1"))->pluck('name')->all();
        $roles = collect(DB::select("SELECT rolname FROM pg_roles WHERE rolname IN ('anon', 'authenticated')"))->pluck('rolname')->all();

        $failed = [];
        if (! $checkOnly) {
            foreach ($open as $table) {
                try {
                    DB::statement('ALTER TABLE public."' . str_replace('"', '""', $table) . '" ENABLE ROW LEVEL SECURITY');
                } catch (\Throwable $e) {
                    $failed[$table] = strtok($e->getMessage(), "\n");
                }
            }
            foreach ($roles as $role) {
                foreach ([
                    "REVOKE ALL ON ALL TABLES IN SCHEMA public FROM {$role}",
                    "REVOKE ALL ON ALL SEQUENCES IN SCHEMA public FROM {$role}",
                    "REVOKE EXECUTE ON ALL FUNCTIONS IN SCHEMA public FROM {$role}",
                    "ALTER DEFAULT PRIVILEGES IN SCHEMA public REVOKE ALL ON TABLES FROM {$role}",
                    "ALTER DEFAULT PRIVILEGES IN SCHEMA public REVOKE ALL ON SEQUENCES FROM {$role}",
                    "ALTER DEFAULT PRIVILEGES IN SCHEMA public REVOKE EXECUTE ON FUNCTIONS FROM {$role}",
                ] as $sql) {
                    try {
                        DB::statement($sql);
                    } catch (\Throwable $e) {
                        $failed[$role] = strtok($e->getMessage(), "\n");
                    }
                }
            }
        }

        return ['fixed' => $open, 'failed' => $failed, 'api_roles' => $roles];
    }
}
