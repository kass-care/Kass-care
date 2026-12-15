<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Facility;
use App\Models\LegalAcceptance;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Home care agency: clients at home, scheduled visits with a service type,
 * EVV location check against the client's home, timesheets and EVV export.
 * Needs the throwaway PostgreSQL test database.
 */
class AgencyJourneyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['security.two_factor.enabled' => false]);
        Notification::fake();
    }

    public function test_agency_day_from_signup_to_evv_export(): void
    {
        $tag = uniqid();
        $this->post(route('register-facility.store'), [
            'facility_name' => "Riverside Home Care {$tag}", 'kind' => 'agency', 'admin_name' => 'Grace Agency', 'admin_email' => "grace{$tag}@example.com",
            'password' => 'grace-pass-123', 'password_confirmation' => 'grace-pass-123', 'plan' => 'facility', 'accept_terms' => '1',
            'form_started' => Crypt::encryptString((string) (time() - 30)),
        ])->assertRedirect();
        $owner = User::where('email', "grace{$tag}@example.com")->firstOrFail();
        $agency = $owner->facility;
        $this->assertSame('agency', $agency->kind);
        LegalAcceptance::record($owner, 'baa', ['signer_title' => 'Owner', 'organization' => $agency->name]);

        // Client living at home, with address, location and ProviderOne ID
        $client = Client::withoutGlobalScopes()->forceCreate(['name' => 'Walter Brooks', 'facility_id' => $agency->id]);
        $this->actingAs($owner)->get(route('facility.agency.client-home', $client->id))->assertOk()->assertSee('Find this address on the map');
        $this->put(route('facility.agency.client-home.update', $client->id), [
            'address' => '4400 NE 77th Ave', 'city' => 'Vancouver', 'state' => 'wa', 'zip' => '98662',
            'home_latitude' => '45.6600', 'home_longitude' => '-122.5900', 'medicaid_id' => '123456789WA', 'home_notes' => 'Side door, friendly dog',
        ])->assertSessionHasNoErrors();
        $this->assertSame('WA', $client->fresh()->state);

        // Caregiver with ProviderOne ID; visit with service and times
        $cg = User::forceCreate(['name' => 'Nia Caregiver', 'email' => "nia{$tag}@example.com", 'password' => Hash::make('nia-pass-1234'), 'role' => 'caregiver', 'facility_id' => $agency->id]);
        $this->put(route('facility.caregivers.update', $cg->id), ['name' => 'Nia Caregiver', 'email' => $cg->email, 'providerone_id' => '204123456'])->assertSessionHasNoErrors();
        $this->assertSame('204123456', $cg->fresh()->providerone_id);
        $this->post(route('facility.visits.store'), ['client_id' => $client->id, 'caregiver_ids' => [$cg->id], 'visit_date' => now(config('app.local_timezone'))->toDateString(),
            'status' => 'scheduled', 'scheduled_start' => '09:00', 'scheduled_end' => '11:00', 'service_code' => 'T1019'])->assertSessionHasNoErrors();
        $visit = Visit::withoutGlobalScopes()->where('client_id', $client->id)->firstOrFail();
        $this->assertSame('T1019', $visit->service_code);

        // AM/PM picker and an overnight shift (10:30 PM to 6:30 AM next morning)
        $this->get(route('facility.visits.create'))->assertOk()->assertSee('scheduled_start_ap', false)->assertSee('type="checkbox" name="caregiver_ids[]"', false);
        $this->post(route('facility.visits.store'), ['client_id' => $client->id, 'caregiver_ids' => [$cg->id], 'visit_date' => now(config('app.local_timezone'))->toDateString(),
            'status' => 'scheduled', 'scheduled_start_h' => '10', 'scheduled_start_m' => '30', 'scheduled_start_ap' => 'PM',
            'scheduled_end_h' => '6', 'scheduled_end_m' => '30', 'scheduled_end_ap' => 'AM'])->assertSessionHasNoErrors();
        $night = Visit::withoutGlobalScopes()->where('client_id', $client->id)->latest('id')->firstOrFail();
        $this->assertSame('22:30', substr((string) $night->scheduled_start, 0, 5));
        $this->assertSame('06:30', substr((string) $night->scheduled_end, 0, 5));
        $this->assertSame('10:30 PM', \App\Support\TimeInput::nice('22:30'));
        $this->assertSame('12:05 AM', \App\Support\TimeInput::nice('00:05'));

        // Schedule shows address and directions
        $this->get(route('facility.agency.schedule'))->assertOk()->assertSee('Walter Brooks')->assertSee('4400 NE 77th Ave')->assertSee('Directions')->assertSee('Personal care services');

        // Caregiver sees directions, checks in at the client's home (not the office)
        $this->actingAs($cg)->get(route('caregiver.dashboard'))->assertOk()->assertSee('Directions')->assertSee('friendly dog');
        $this->post(route('caregiver.checkin.store', $visit->id), ['latitude' => '45.66005', 'longitude' => '-122.59003']);
        $this->assertSame('ok', $visit->fresh()->check_in_location_status);
        $this->post(route('caregiver.care-logs.store'), ['visit_id' => $visit->id, 'care_notes' => 'Bathing and lunch']);
        $this->post(route('caregiver.checkout.save', $visit->id), ['latitude' => '45.66005', 'longitude' => '-122.59003'])->assertRedirect();
        $v = $visit->fresh();
        $this->assertSame('completed', $v->status);

        // Timesheets and EVV export
        $this->actingAs($owner)->get(route('facility.agency.timesheets'))->assertOk()->assertSee('Nia Caregiver')->assertSee('Walter Brooks');
        $csv = $this->get(route('facility.agency.timesheets', ['format' => 'csv']))->assertOk()->streamedContent();
        $this->assertStringContainsString('Nia Caregiver', $csv);
        $this->get(route('facility.agency.evv'))->assertOk()->assertSee('Every visit in these dates has all EVV details');
        $evv = $this->get(route('facility.agency.evv', ['format' => 'csv']))->assertOk()->streamedContent();
        $this->assertStringContainsString('Client ProviderOne ID', $evv);
        $this->assertStringContainsString('123456789WA', $evv);
        $this->assertStringContainsString('204123456', $evv);
        $this->assertStringContainsString('T1019', $evv);
        $this->assertStringContainsString('"At the home"', $evv);

        // A spreadsheet formula in a name is neutralised
        $client->forceFill(['name' => '=HYPERLINK("http://bad")'])->save();
        $evv2 = $this->get(route('facility.agency.evv', ['format' => 'csv']))->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $evv2);

        // Another agency cannot open this client's home page
        $other = Facility::forceCreate(['name' => 'Other ' . $tag, 'subscription_status' => 'active', 'plan' => 'facility']);
        $o = User::forceCreate(['name' => 'O', 'email' => "o{$tag}@example.com", 'password' => Hash::make('x-pass-123456'), 'role' => 'admin', 'plan' => 'facility', 'facility_id' => $other->id, 'subscription_status' => 'active']);
        LegalAcceptance::record($o, 'baa', []);
        $this->actingAs($o)->get(route('facility.agency.client-home', $client->id))->assertNotFound();
        $this->get(route('facility.agency.evv'))->assertOk()->assertDontSee('123456789WA');
    }
}
