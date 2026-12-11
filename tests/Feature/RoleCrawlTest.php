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
class RoleCrawlTest extends TestCase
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
        $u = fn (array $a) => User::forceCreate(array_merge([
            'password' => Hash::make('secret-pass-123'),
            'subscription_status' => 'active',
            'email_verified_at' => now(),
        ], $a));
        $tag = uniqid();

        $facility = Facility::forceCreate(['name' => 'Crawl AFH ' . $tag, 'subscription_status' => 'active', 'plan' => 'facility']);
        $super = $u(['name' => 'Super Admin', 'email' => "super{$tag}@example.com", 'role' => 'super_admin']);
        $admin = $u(['name' => 'Owner Jane', 'email' => "owner{$tag}@example.com", 'role' => 'admin', 'facility_id' => $facility->id, 'plan' => 'facility']);
        $provider = $u(['name' => 'Grace Wanjiru', 'email' => "prov{$tag}@example.com", 'role' => 'provider', 'plan' => 'provider_pro']);
        $cgUser = $u(['name' => 'Cara Giver', 'email' => "cg{$tag}@example.com", 'role' => 'caregiver', 'facility_id' => $facility->id]);
        $family = $u(['name' => 'Fam Ily', 'email' => "fam{$tag}@example.com", 'role' => 'family', 'facility_id' => $facility->id]);

        DB::table('facility_provider')->insert(['facility_id' => $facility->id, 'provider_id' => $provider->id, 'created_at' => now(), 'updated_at' => now()]);
        $caregiver = Caregiver::withoutGlobalScopes()->forceCreate(['user_id' => $cgUser->id, 'facility_id' => $facility->id, 'name' => 'Cara Giver', 'email' => $cgUser->email, 'status' => 'Active']);
        $client = Client::withoutGlobalScopes()->forceCreate(['name' => 'Mary Ann Otieno', 'facility_id' => $facility->id, 'provider_id' => $provider->id, 'caregiver_id' => $caregiver->id, 'date_of_birth' => '1944-03-02', 'gender' => 'female']);
        $visit = Visit::withoutGlobalScopes()->forceCreate(['client_id' => $client->id, 'facility_id' => $facility->id, 'provider_id' => $provider->id, 'caregiver_id' => $caregiver->id, 'visit_date' => now()->toDateString(), 'start_time' => now()->toDateTimeString(), 'status' => 'scheduled']);
        $family->forceFill(['client_id' => $client->id, 'relationship' => 'Daughter'])->save();
        foreach ([$admin, $provider] as $owner) {
            \App\Models\LegalAcceptance::record($owner, 'baa', ['signer_title' => 'Owner', 'organization' => 'Crawl AFH']);
        }
        $note = ProviderNote::forceCreate(['visit_id' => $visit->id, 'client_id' => $client->id, 'provider_id' => $provider->id, 'status' => 'signed', 'signed_at' => now(), 'note' => 'A: stable. P: continue.']);

        $plan = \App\Models\CarePlan::forceCreate(['client_id' => $client->id, 'facility_id' => $facility->id, 'version' => 1, 'status' => 'draft', 'plan_type' => 'full', 'sections' => ['eating' => ['needs' => 'Soft diet']]]);
        $this->ids = ['plan' => $plan->id,
            'facility' => $facility->id, 'client' => $client->id, 'patient' => $client->id,
            'visit' => $visit->id, 'caregiver' => $caregiver->id, 'providerNote' => $note->id,
            'note' => $note->id, 'user' => $cgUser->id, 'id' => $client->id,
        ];

        return compact('super', 'admin', 'provider', 'cgUser', 'family', 'facility');
    }

    public function test_every_page_opens_for_every_role(): void
    {
        $w = $this->world();
        $roles = ['super_admin' => $w['super'], 'admin' => $w['admin'], 'provider' => $w['provider'], 'caregiver' => $w['cgUser'], 'family' => $w['family']];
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
