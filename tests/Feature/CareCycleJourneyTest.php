<?php

namespace Tests\Feature;

use App\Models\CareLog;
use App\Models\Client;
use App\Models\Facility;
use App\Models\LegalAcceptance;
use App\Models\Medication;
use App\Models\ProviderNote;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * The whole care cycle, the way real customers use it:
 * facility sign-up and BAA, residents, caregivers, visits, medications,
 * caregiver check-in / care log / eMAR / incident / check-out, family portal,
 * provider visit note, and the walls between facilities.
 *
 * Needs the throwaway PostgreSQL test database (never real data):
 *   DB_CONNECTION=pgsql DB_DATABASE=kc_prod vendor/bin/phpunit tests/Feature/CareCycleJourneyTest.php
 */
class CareCycleJourneyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['security.two_factor.enabled' => false]);
    }

    private function owner(): array
    {
        $tag = uniqid();
        $facility = Facility::forceCreate(['name' => "Sunrise AFH {$tag}", 'subscription_status' => 'active', 'plan' => 'facility']);
        $owner = User::forceCreate(['name' => 'Jane Owner', 'email' => "owner{$tag}@example.com", 'password' => Hash::make('secret-pass-123'),
            'role' => 'admin', 'facility_id' => $facility->id, 'plan' => 'facility', 'subscription_status' => 'active']);
        LegalAcceptance::record($owner, 'baa', ['signer_title' => 'Owner', 'organization' => $facility->name]);

        return [$facility, $owner, $tag];
    }

    public function test_public_signup_goes_to_facility_signup_and_owner_must_accept_baa(): void
    {
        $this->get('/register')->assertRedirect(route('register-facility'));

        [$facility] = $this->owner();
        $fresh = User::forceCreate(['name' => 'New Owner', 'email' => 'new' . uniqid() . '@example.com', 'password' => Hash::make('x-pass-123456'),
            'role' => 'admin', 'facility_id' => $facility->id, 'plan' => 'facility', 'subscription_status' => 'active']);
        // same facility already accepted: no block
        $this->actingAs($fresh)->get(route('facility.patients.index'))->assertOk();

        $other = Facility::forceCreate(['name' => 'No BAA Home ' . uniqid(), 'subscription_status' => 'active', 'plan' => 'facility']);
        $u = User::forceCreate(['name' => 'Bo Owner', 'email' => 'bo' . uniqid() . '@example.com', 'password' => Hash::make('x-pass-123456'),
            'role' => 'admin', 'facility_id' => $other->id, 'plan' => 'facility', 'subscription_status' => 'active']);
        $this->actingAs($u)->get(route('facility.patients.index'))->assertRedirect(route('legal.baa.accept'));
        $this->get(route('legal.baa.accept'))->assertOk()->assertSee('Business Associate Agreement')->assertSee('Accept and continue');
        $this->post(route('legal.baa.store'), ['signer_name' => 'Bo Owner', 'signer_title' => 'Owner', 'organization' => $other->name])
            ->assertSessionHasErrors('agree');
        $this->post(route('legal.baa.store'), ['signer_name' => 'Bo Owner', 'signer_title' => 'Owner', 'organization' => $other->name, 'agree' => '1'])
            ->assertRedirect();
        $this->assertTrue(LegalAcceptance::hasCurrentBaa($u));
        $this->get(route('facility.patients.index'))->assertOk();
        $this->get(route('legal.baa'))->assertOk()->assertSee('Accepted electronically by Bo Owner');
        $this->get(route('privacy'))->assertOk()->assertSee('business associate');
    }

    public function test_full_care_cycle(): void
    {
        [$facility, $owner, $tag] = $this->owner();
        $this->actingAs($owner);

        // Resident
        $this->post(route('facility.patients.store'), ['name' => 'Mary Ann Otieno', 'date_of_birth' => '1944-03-02', 'gender' => 'female', 'room_number' => '3'])
            ->assertSessionHasNoErrors();
        $client = Client::withoutGlobalScopes()->where('facility_id', $facility->id)->where('name', 'Mary Ann Otieno')->firstOrFail();

        // Caregiver
        $this->post(route('facility.caregivers.store'), ['name' => 'Cara Giver', 'email' => "cara{$tag}@example.com", 'password' => 'cara-pass-123', 'password_confirmation' => 'cara-pass-123'])
            ->assertSessionHasNoErrors();
        $cg = User::where('email', "cara{$tag}@example.com")->firstOrFail();
        $this->assertSame('caregiver', $cg->role);
        $this->assertSame($facility->id, (int) $cg->facility_id);

        // Visit
        $this->post(route('facility.visits.store'), ['client_id' => $client->id, 'caregiver_ids' => [$cg->id], 'visit_date' => now()->toDateString(), 'status' => 'scheduled'])
            ->assertSessionHasNoErrors();
        $visit = Visit::withoutGlobalScopes()->where('client_id', $client->id)->latest('id')->firstOrFail();

        // Medication
        $this->post(route('medications.store', $client->id), ['medication_name' => 'Lisinopril', 'dose' => '10 mg', 'frequency' => 'Daily', 'route' => 'By mouth', 'emar_times' => ['Morning'], 'status' => 'active'])
            ->assertSessionHasNoErrors();
        $med = Medication::where('client_id', $client->id)->firstOrFail();

        // ---- caregiver's day
        $this->actingAs($cg);
        $this->get(route('caregiver.dashboard'))->assertOk()->assertSee('Mary Ann Otieno');
        $this->post(route('caregiver.checkin.store', $visit->id), ['latitude' => '45.69', 'longitude' => '-122.66'])->assertSessionHasNoErrors();
        $this->assertSame('in_progress', $visit->fresh()->status);
        $this->post(route('caregiver.care-logs.store'), ['visit_id' => $visit->id, 'adl_status' => 'Independent', 'meal_notes' => 'Ate breakfast', 'blood_pressure' => '128/80', 'care_notes' => 'Good day'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(CareLog::withoutGlobalScopes()->where('visit_id', $visit->id)->exists());
        $this->get(route('caregiver.emar.index'))->assertOk()->assertSee('Lisinopril');
        $this->post(route('caregiver.emar.administer', $med->id), ['scheduled_time' => 'Morning', 'status' => 'given'])->assertSessionHasNoErrors();
        $this->post(route('caregiver.incidents.store'), ['client_id' => $client->id, 'incident_type' => 'Fall', 'severity' => 'low', 'description' => 'Slipped, no injury'])
            ->assertSessionHasNoErrors();
        $this->get(route('caregiver.checkout', $visit->id))->assertOk();
        $this->post(route('caregiver.checkout.save', $visit->id), ['visit_summary' => 'All done', 'latitude' => '45.69', 'longitude' => '-122.66'])
            ->assertSessionHasNoErrors()->assertRedirect(route('caregiver.visits'));
        $this->assertSame('completed', $visit->fresh()->status);

        // ---- family portal
        $this->actingAs($owner);
        $this->post(route('kc.family.store'), ['name' => 'Ruth Otieno', 'email' => "ruth{$tag}@example.com", 'relationship' => 'Daughter', 'client_id' => $client->id])
            ->assertSessionHasNoErrors();
        $fam = User::where('email', "ruth{$tag}@example.com")->firstOrFail();
        $this->actingAs($fam)->get(route('family.dashboard'))->assertOk()->assertSee('Mary Ann');

        // ---- provider writes and signs a visit note for this resident
        $prov = User::forceCreate(['name' => 'Dr Grace', 'email' => "doc{$tag}@example.com", 'password' => Hash::make('x-pass-123456'),
            'role' => 'provider', 'plan' => 'provider_pro', 'subscription_status' => 'active']);
        LegalAcceptance::record($prov, 'baa', ['signer_title' => 'MD', 'organization' => 'Grace Clinic']);
        DB::table('facility_provider')->insert(['facility_id' => $facility->id, 'provider_id' => $prov->id, 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($prov);
        $this->post(route('provider.patients.start-visit', $client->id))->assertRedirect();
        $pv = Visit::withoutGlobalScopes()->where('client_id', $client->id)->latest('id')->firstOrFail();
        $this->get(route('provider.notes.create', ['visit_id' => $pv->id]))->assertOk();
        $this->post(route('provider.notes.store'), ['visit_id' => $pv->id, 'chief_complaint' => 'Routine', 'subjective' => 'No complaints', 'objective' => 'Stable', 'assessment' => 'HTN stable', 'plan' => 'Continue'])
            ->assertSessionHasNoErrors();
        $this->assertSame('signed', ProviderNote::where('visit_id', $pv->id)->value('status'));
    }

    public function test_facilities_cannot_see_each_other(): void
    {
        [$facA, $ownerA] = $this->owner();
        [$facB, $ownerB] = $this->owner();
        $resident = Client::withoutGlobalScopes()->forceCreate(['name' => 'Secret Resident ' . uniqid(), 'facility_id' => $facA->id]);

        $this->actingAs($ownerB);
        $this->post(route('select.facility', $facA->id))->assertForbidden();
        // Even a tampered session is ignored
        $this->withSession(['facility_id' => $facA->id])->get(route('facility.patients.index'))->assertOk()->assertDontSee($resident->name);
        $this->assertFalse(Client::where('id', $resident->id)->exists());

        // A provider not linked to facility A sees nothing from it
        $prov = User::forceCreate(['name' => 'Dr Other', 'email' => 'o' . uniqid() . '@example.com', 'password' => Hash::make('x-pass-123456'),
            'role' => 'provider', 'plan' => 'provider_pro', 'subscription_status' => 'active']);
        LegalAcceptance::record($prov, 'baa', []);
        $this->actingAs($prov);
        $this->post(route('select.facility', $facA->id))->assertForbidden();
        $this->assertFalse(Client::where('id', $resident->id)->exists());
        $this->assertFalse(Visit::where('facility_id', $facA->id)->exists());

        // An account with no facility sees nothing
        $orphan = User::forceCreate(['name' => 'Orphan', 'email' => 'x' . uniqid() . '@example.com', 'password' => Hash::make('x-pass-123456'),
            'role' => 'admin', 'subscription_status' => 'active']);
        $this->actingAs($orphan);
        $this->assertSame(0, Client::count());

        // Old open pages now need a sign-in
        auth()->logout();
        $this->get('/facility/visits')->assertRedirect(route('login'));
        $this->get('/providers')->assertRedirect(route('login'));
    }
}
