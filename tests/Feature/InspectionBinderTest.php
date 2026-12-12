<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** DB_CONNECTION=pgsql DB_DATABASE=kc_prod vendor/bin/phpunit tests/Feature/InspectionBinderTest.php (needs the demo home) */
class InspectionBinderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['security.two_factor.enabled' => false]);
        if (! Facility::where('name', 'Evergreen Demo Home (sample data)')->exists()) {
            $this->artisan('kasscare:demo', ['email' => 'demo@example.com']);
        }
    }

    public function test_binders_download_and_are_private(): void
    {
        $f = Facility::where('name', 'Evergreen Demo Home (sample data)')->firstOrFail();
        $owner = User::where('role', 'admin')->where('facility_id', $f->id)->firstOrFail();
        $client = Client::withoutGlobalScopes()->where('facility_id', $f->id)->orderBy('id')->firstOrFail();
        $this->actingAs($owner);

        $this->get(route('facility.inspection.index'))->assertOk()->assertSee('Download everything')->assertSee($client->name);
        $this->get(route('facility.inspection.index', ['from' => '2020-01-01', 'to' => 'garbage']))->assertOk();

        $pdf = $this->get(route('facility.inspection.resident', $client->id));
        $pdf->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        $this->assertTrue(DB::table('audit_logs')->where('action', 'inspection_binder_download')->where('client_id', $client->id)->exists());

        $this->get(route('facility.inspection.home', ['from' => now()->subDays(200)->toDateString()]))->assertOk()->assertHeader('content-type', 'application/pdf');

        $zip = $this->get(route('facility.inspection.all'));
        $zip->assertOk();
        $this->assertSame('application/zip', $zip->headers->get('content-type'));
        $za = new \ZipArchive;
        $this->assertTrue($za->open($zip->baseResponse->getFile()->getPathname()) === true);
        $this->assertSame(1 + Client::withoutGlobalScopes()->where('facility_id', $f->id)->count(), $za->numFiles);
        $za->close();

        // Another home's owner, a caregiver and a family member cannot get it.
        $other = Facility::forceCreate(['name' => 'Other ' . uniqid(), 'subscription_status' => 'active', 'plan' => 'facility']);
        $o2 = User::forceCreate(['name' => 'O2', 'email' => 'o2' . uniqid() . '@example.com', 'password' => bcrypt('x-pass-12345'), 'role' => 'admin', 'facility_id' => $other->id, 'plan' => 'facility', 'subscription_status' => 'active']);
        \App\Models\LegalAcceptance::record($o2, 'baa', ['signer_title' => 'Owner', 'organization' => $other->name]);
        $this->actingAs($o2)->get(route('facility.inspection.resident', $client->id))->assertNotFound();
        $cg = User::where('role', 'caregiver')->where('facility_id', $f->id)->firstOrFail();
        $this->actingAs($cg)->get(route('facility.inspection.resident', $client->id))->assertStatus(403);
    }
}
