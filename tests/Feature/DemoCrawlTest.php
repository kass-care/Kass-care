<?php

namespace Tests\Feature;

use App\Models\Caregiver;
use App\Models\Client;
use App\Models\Facility;
use App\Models\ProviderNote;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Opens every GET page as each kind of user and reports any page that
 * crashes (HTTP 500). Needs the throwaway PostgreSQL test database.
 *
 * Run: DB_CONNECTION=pgsql DB_DATABASE=kasscare_test vendor/bin/phpunit tests/Feature/RoleCrawlTest.php
 */
class DemoCrawlTest extends TestCase
{
    private array $ids = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['security.two_factor.enabled' => false]);
    }

    private function world(): array
    {
        // Opens every page as each role in the realistic demo home.
        \Illuminate\Support\Facades\Artisan::call('kasscare:demo', ['email' => 'demo@example.com', '--reset' => true]);
        $f = \App\Models\Facility::where('name', \App\Console\Commands\DemoFacility::NAME)->firstOrFail();
        $by = fn ($r) => User::where('facility_id', $f->id)->where('role', $r)->firstOrFail();
        $prov = User::where('email', 'demo+demo-provider@example.com')->firstOrFail();
        $client = Client::withoutGlobalScopes()->where('facility_id', $f->id)->orderBy('id')->firstOrFail();
        $visit = Visit::withoutGlobalScopes()->where('client_id', $client->id)->orderBy('id')->firstOrFail();
        $note = ProviderNote::where('client_id', $client->id)->firstOrFail();
        $plan = \App\Models\CarePlan::where('client_id', $client->id)->firstOrFail();
        $this->ids = ['facility' => $f->id, 'client' => $client->id, 'patient' => $client->id, 'visit' => $visit->id,
            'caregiver' => Caregiver::withoutGlobalScopes()->where('facility_id', $f->id)->value('id'), 'providerNote' => $note->id, 'note' => $note->id,
            'user' => $by('caregiver')->id, 'id' => $client->id, 'plan' => $plan->id];
        return ['super' => User::where('role', 'super_admin')->first() ?? $by('admin'), 'admin' => $by('admin'), 'provider' => $prov, 'cgUser' => $by('caregiver'), 'family' => $by('family'), 'facility' => $f];
    }

    public function test_every_page_opens_for_every_role(): void
    {
        $w = $this->world();
        $roles = ['admin' => $w['admin'], 'provider' => $w['provider'], 'caregiver' => $w['cgUser'], 'family' => $w['family']];
        $skip = '#^(logout|stripe|_ignition|sanctum|up$|storage|livewire|telescope|horizon)#';
        $failures = [];
        $visited = 0;

        foreach ($roles as $roleName => $user) {
            foreach (Route::getRoutes() as $route) {
                if (! in_array('GET', $route->methods(), true)) {
                    continue;
                }
                $uri = $route->uri();
                if (preg_match($skip, $uri) || str_contains($uri, 'download') || str_contains($uri, '837') || str_contains($uri, 'export')) {
                    continue;
                }
                // fill {params} with our test records
                $missing = false;
                $path = preg_replace_callback('/\{(\w+)\??\}/', function ($m) use (&$missing) {
                    $key = $m[1];
                    foreach ([$key, preg_replace('/_?id$/i', '', $key)] as $k) {
                        if (isset($this->ids[$k])) {
                            return $this->ids[$k];
                        }
                    }
                    $missing = true;
                    return '0';
                }, $uri);
                if ($missing) {
                    continue;
                }

                $this->flushSession();
                $this->actingAs($user);
                session(['facility_id' => $w['facility']->id, 'last_activity_at' => time()]);
                $visited++;
                try {
                    $res = $this->get('/' . ltrim($path, '/'));
                    $status = $res->getStatusCode();
                    if ($status >= 500) {
                        $e = $res->exception;
                        $failures[] = sprintf('[%s] %s -> %d %s', $roleName, $path, $status, $e ? (class_basename($e) . ': ' . mb_substr($e->getMessage(), 0, 220) . ' @ ' . str_replace(base_path() . '/', '', $e->getFile()) . ':' . $e->getLine()) : '');
                    }
                } catch (\Throwable $e) {
                    $failures[] = sprintf('[%s] %s -> THROW %s: %s', $roleName, $path, class_basename($e), mb_substr($e->getMessage(), 0, 220));
                }
            }
        }

        fwrite(STDERR, "\nVisited {$visited} page loads.\n" . implode("\n", $failures) . "\n");
        $this->assertSame([], $failures, count($failures) . ' pages crash');
    }
}
