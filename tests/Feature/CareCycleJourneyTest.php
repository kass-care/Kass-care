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

    public function test_facility_signup_trial_and_caregiver_invite(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        $tag = uniqid();

        // Facility sign-up starts a 30-day trial and lands on the facility home, not a payment wall
        $res = $this->post(route('register-facility.store'), [
            'facility_name' => "Hillside AFH {$tag}", 'admin_name' => 'Ann Owner', 'admin_email' => "ann{$tag}@example.com",
            'password' => 'ann-pass-12345', 'password_confirmation' => 'ann-pass-12345', 'plan' => 'facility', 'accept_terms' => '1',
            'form_started' => \Illuminate\Support\Facades\Crypt::encryptString((string) (time() - 30)),
        ]);
        $res->assertRedirect(route('facility.admin.home'));
        $owner = User::where('email', "ann{$tag}@example.com")->firstOrFail();
        $this->assertSame('trialing', $owner->facility->subscription_status);
        $this->assertTrue($owner->facility->trial_ends_at->isFuture());
        \Illuminate\Support\Facades\Notification::assertSentTo($owner, \App\Notifications\WelcomeOwner::class);

        // BAA first, then the facility pages open under the trial
        $this->get(route('facility.patients.index'))->assertRedirect(route('legal.baa.accept'));
        $this->post(route('legal.baa.store'), ['signer_name' => 'Ann Owner', 'signer_title' => 'Owner', 'organization' => "Hillside AFH {$tag}", 'agree' => '1']);
        $this->get(route('facility.patients.index'))->assertOk();
        $this->get(route('facility.caregivers.create'))->assertOk()->assertSee('Email them an invite');

        $this->post(route('facility.caregivers.store'), ['name' => 'Ivy Invitee', 'email' => "ivy{$tag}@example.com", 'setup' => 'invite'])
            ->assertSessionHasNoErrors()->assertSessionHas('success');
        $ivy = User::where('email', "ivy{$tag}@example.com")->firstOrFail();
        $this->assertNotNull($ivy->invited_at);
        $this->assertNull($ivy->password_set_at);
        $url = null;
        \Illuminate\Support\Facades\Notification::assertSentTo($ivy, \App\Notifications\AccountInvite::class, function ($n) use (&$url) {
            $url = $n->url;
            return true;
        });
        $this->get(route('facility.caregivers.index'))->assertOk()->assertSee('Send invite again');

        // Caregiver sets a password from the email link
        auth()->logout();
        $this->get($url)->assertOk()->assertSee('Welcome, Ivy Invitee');
        $this->post($url, ['password' => 'short', 'password_confirmation' => 'short'])->assertSessionHasErrors('password');
        $this->post($url, ['password' => 'ivy-new-pass-1', 'password_confirmation' => 'ivy-new-pass-1'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($ivy);
        $this->assertNotNull($ivy->fresh()->password_set_at);
        // Link cannot be reused, and a tampered link is refused
        auth()->logout();
        $this->post($url, ['password' => 'hijack-pass-1', 'password_confirmation' => 'hijack-pass-1'])->assertForbidden();
        $this->get(route('invite.accept', $ivy->id))->assertForbidden();

        // Setting a password yourself also works, and the two must match
        $this->actingAs($owner)->post(route('facility.caregivers.store'), ['name' => 'Pat Pass', 'email' => "pat{$tag}@example.com", 'setup' => 'password', 'password' => 'pat-pass-123', 'password_confirmation' => 'nope'])
            ->assertSessionHasErrors('password');
        $this->post(route('facility.caregivers.store'), ['name' => 'Pat Pass', 'email' => "pat{$tag}@example.com", 'setup' => 'password', 'password' => 'pat-pass-123', 'password_confirmation' => 'pat-pass-123'])
            ->assertSessionHasNoErrors();

        // An expired trial is sent to billing
        $owner->facility->forceFill(['trial_ends_at' => now()->subDay()])->save();
        $this->get(route('facility.patients.index'))->assertRedirect(route('billing.notice'));
    }

    public function test_negotiated_care_plan_cycle(): void
    {
        [$facility, $owner, $tag] = $this->owner();
        $resident = Client::withoutGlobalScopes()->forceCreate(['name' => 'Joseph Kamau', 'facility_id' => $facility->id, 'allergies' => 'Penicillin']);
        $cgUser = User::forceCreate(['name' => 'Cara', 'email' => "cara{$tag}@example.com", 'password' => Hash::make('x-pass-123456'), 'role' => 'caregiver', 'facility_id' => $facility->id]);
        $this->actingAs($owner);

        $this->get(route('facility.care-plans.index'))->assertOk()->assertSee('Joseph Kamau')->assertSee('Create plan');
        $this->get(route('facility.care-plans.create', $resident->id))->assertOk()->assertSee('Mobility and transfers');
        $this->post(route('facility.care-plans.store', $resident->id), [
            'plan_type' => 'full', 'move_in_date' => '2026-11-01', 'medication_support' => 'administration', 'participants' => 'Joseph, son Peter',
            'sections' => ['mobility' => ['needs' => 'Walker, one-person standby assist', 'how_often' => 'All transfers'], 'eating' => ['preferences' => 'Likes ugali and tea']],
            'emergency_evacuation' => 'Needs one staff to guide him out',
        ])->assertSessionHasNoErrors();
        $plan = \App\Models\CarePlan::where('client_id', $resident->id)->firstOrFail();
        $this->assertSame('draft', $plan->status);
        $this->assertSame(['eating', 'mobility'], array_keys($plan->sections));

        // caregiver cannot see a draft
        $this->actingAs($cgUser)->get(route('caregiver.care-plans.show', $resident->id))->assertOk()->assertSee('does not have an active care plan');

        // sign it
        $this->actingAs($owner)->get(route('facility.care-plans.show', $plan))->assertOk()->assertSee('Sign and make active')->assertSee('Penicillin');
        $this->post(route('facility.care-plans.sign', $plan), ['provider_signed_name' => 'Jane Owner', 'resident_signed_name' => 'Joseph Kamau', 'resident_signed_relationship' => 'Self', 'effective_date' => now()->toDateString(), 'next_review_date' => now()->addYear()->toDateString()])
            ->assertSessionHasErrors('confirm');
        $this->post(route('facility.care-plans.sign', $plan), ['provider_signed_name' => 'Jane Owner', 'resident_signed_name' => 'Joseph Kamau', 'resident_signed_relationship' => 'Self', 'effective_date' => now()->toDateString(), 'next_review_date' => now()->addYear()->toDateString(), 'confirm' => '1'])
            ->assertSessionHasNoErrors();
        $this->assertSame('active', $plan->fresh()->status);
        $this->put(route('facility.care-plans.update', $plan), ['plan_type' => 'full'])->assertForbidden();

        // caregiver now sees it
        $this->actingAs($cgUser)->get(route('caregiver.care-plans.show', $resident->id))->assertOk()->assertSee('Walker, one-person standby assist')->assertSee('Likes ugali');

        // revise: new draft copies the plan; signing it archives version 1
        $this->actingAs($owner)->get(route('facility.care-plans.create', $resident->id))->assertOk()->assertSee('Walker, one-person standby assist');
        $this->post(route('facility.care-plans.store', $resident->id), ['plan_type' => 'full', 'review_reason' => 'Significant change', 'sections' => ['mobility' => ['needs' => 'Wheelchair now, two-person transfer']]])->assertSessionHasNoErrors();
        $v2 = \App\Models\CarePlan::where('client_id', $resident->id)->where('version', 2)->firstOrFail();
        $this->post(route('facility.care-plans.sign', $v2), ['provider_signed_name' => 'Jane Owner', 'resident_signed_name' => 'Peter Kamau', 'resident_signed_relationship' => 'Son', 'effective_date' => now()->toDateString(), 'next_review_date' => now()->addMonths(6)->toDateString(), 'confirm' => '1']);
        $this->assertSame('archived', $plan->fresh()->status);
        $this->assertSame($v2->id, \App\Models\CarePlan::activeFor($resident->id)->id);

        // another facility cannot open it
        [, $ownerB] = $this->owner();
        $this->actingAs($ownerB)->get(route('facility.care-plans.show', $v2))->assertNotFound();
        $this->get(route('facility.care-plans.create', $resident->id))->assertNotFound();
    }

    public function test_visit_location_check_and_caregiver_deactivation(): void
    {
        [$facility, $owner, $tag] = $this->owner();
        $client = Client::withoutGlobalScopes()->forceCreate(['name' => 'Agnes W', 'facility_id' => $facility->id]);
        $cg = User::forceCreate(['name' => 'Cara', 'email' => "cara{$tag}@example.com", 'password' => Hash::make('cara-pass-1234'), 'role' => 'caregiver', 'facility_id' => $facility->id]);
        $mk = fn () => Visit::withoutGlobalScopes()->forceCreate(['client_id' => $client->id, 'facility_id' => $facility->id, 'caregiver_id' => $cg->id, 'visit_date' => now()->toDateString(), 'start_time' => now(), 'status' => 'scheduled']);

        // Owner saves the home location (Vancouver WA), 500 ft
        $this->actingAs($owner)->get(route('facility.location.edit'))->assertOk()->assertSee('Use my current location');
        $this->put(route('facility.location.update'), ['latitude' => '45.6995', 'longitude' => '-122.6587', 'radius_feet' => 500])->assertSessionHasNoErrors();
        $this->assertEquals(152, $facility->fresh()->allowed_radius_meters);

        // At the home: fine. 2 km away: flagged with an alert. No GPS: flagged.
        $v1 = $mk(); $v2 = $mk(); $v3 = $mk();
        $this->actingAs($cg)->post(route('caregiver.checkin.store', $v1->id), ['latitude' => '45.6996', 'longitude' => '-122.6588']);
        $this->post(route('caregiver.checkin.store', $v2->id), ['latitude' => '45.7180', 'longitude' => '-122.6587']);
        $this->post(route('caregiver.checkin.store', $v3->id), []);
        $this->assertSame('ok', $v1->fresh()->check_in_location_status);
        $this->assertSame('far', $v2->fresh()->check_in_location_status);
        $this->assertGreaterThan(1900, $v2->fresh()->check_in_distance_m);
        $this->assertSame('no_gps', $v3->fresh()->check_in_location_status);
        $this->assertSame(2, \App\Models\Alert::withoutGlobalScopes()->where('facility_id', $facility->id)->where('type', 'evv_location')->count());
        $this->actingAs($owner)->get(route('facility.location.edit'))->assertSee('Agnes W')->assertSee('Away from the home');
        $this->get(route('facility.visits.index'))->assertOk()->assertSee('Check location');

        // Deactivate keeps the records and blocks sign-in; reactivate restores
        $this->delete(route('facility.caregivers.destroy', $cg->id))->assertSessionHas('success');
        $this->assertNotNull($cg->fresh()->deactivated_at);
        $this->assertTrue(User::whereKey($cg->id)->exists());
        $this->get(route('facility.caregivers.index'))->assertSee('Reactivate');
        $this->get(route('facility.visits.create'))->assertOk()->assertDontSee("cara{$tag}@example.com");
        auth()->logout();
        $this->post('/login', ['email' => "cara{$tag}@example.com", 'password' => 'cara-pass-1234'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->actingAs($cg->fresh())->get(route("caregiver.dashboard"))->assertRedirect(route("login"));
        $this->actingAs($owner)->post(route('facility.caregivers.reactivate', $cg->id));
        $this->assertNull($cg->fresh()->deactivated_at);
    }

    public function test_trial_reminders_and_restart(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        [$facility, $owner] = $this->owner();
        $facility->forceFill(['subscription_status' => 'trialing', 'trial_ends_at' => now()->addDays(7)->setTime(12, 0)])->save();
        $this->artisan('kasscare:trial-reminders')->assertSuccessful();
        \Illuminate\Support\Facades\Notification::assertSentTo($owner, \App\Notifications\TrialEnding::class, fn ($n) => $n->daysLeft === 7);

        $stuck = Facility::forceCreate(['name' => 'Stuck AFH ' . uniqid(), 'subscription_status' => 'pending', 'plan' => 'facility']);
        $o = User::forceCreate(['name' => 'Stuck Owner', 'email' => 's' . uniqid() . '@example.com', 'password' => Hash::make('x-pass-123456'), 'role' => 'admin', 'facility_id' => $stuck->id, 'subscription_status' => 'pending']);
        $this->artisan('kasscare:restart-trials', ['--facility' => [$stuck->id]])->assertSuccessful();
        $this->assertSame('pending', $stuck->fresh()->subscription_status); // list only
        $this->artisan('kasscare:restart-trials', ['--facility' => [$stuck->id], '--go' => true])->assertSuccessful();
        $this->assertSame('trialing', $stuck->fresh()->subscription_status);
        $this->assertTrue($stuck->fresh()->trial_ends_at->isFuture());
        \Illuminate\Support\Facades\Notification::assertSentTo($o, \App\Notifications\TrialRestarted::class);
    }

    public function test_owner_runs_several_homes_within_plan_limit(): void
    {
        [$first, $owner] = $this->owner();
        $owner->forceFill(['plan' => 'facility'])->save();
        $resA = Client::withoutGlobalScopes()->forceCreate(['name' => 'Home A Resident ' . uniqid(), 'facility_id' => $first->id]);
        $this->actingAs($owner)->get(route('facility.homes.index'))->assertOk()->assertSee('1 of 3 homes used');

        $this->post(route('facility.homes.store'), ['name' => 'Second Home'])->assertRedirect();
        $this->post(route('facility.homes.store'), ['name' => 'Third Home'])->assertRedirect();
        $this->post(route('facility.homes.store'), ['name' => 'Fourth Home'])->assertSessionHas('error');
        $this->assertCount(3, $owner->fresh()->allOwnedFacilityIds());

        // Working in the third home: home A's resident is not shown there
        $third = Facility::where('name', 'Third Home')->whereIn('id', $owner->allOwnedFacilityIds())->firstOrFail();
        $this->assertSame((int) $third->id, (int) session('facility_id'));
        $this->actingAs($owner->fresh()); // in the app the account is reloaded on every page
        $this->get(route('facility.patients.index'))->assertOk()->assertDontSee($resA->name);
        $this->post(route('facility.patients.store'), ['name' => 'Third Home Resident'])->assertSessionHasNoErrors();
        $this->assertSame((int) $third->id, (int) Client::withoutGlobalScopes()->where('name', 'Third Home Resident')->latest('id')->value('facility_id'));

        // Switch back to the first home
        $this->post(route('select.facility', $first->id))->assertRedirect();
        $this->actingAs($owner->fresh());
        $this->get(route('facility.patients.index'))->assertSee($resA->name)->assertDontSee('Third Home Resident');

        // Unlimited plan has no cap
        $owner->refresh()->forceFill(['plan' => 'facility_unlimited'])->save();
        $this->actingAs($owner);
        $this->get(route('facility.homes.index'))->assertSee('unlimited homes');
        $this->post(route('facility.homes.store'), ['name' => 'Fourth Home'])->assertSessionDoesntHaveErrors();
        $this->assertCount(4, $owner->fresh()->allOwnedFacilityIds());

        // Another owner cannot switch into these homes
        [, $other] = $this->owner();
        $this->actingAs($other)->post(route('select.facility', $third->id))->assertForbidden();

        // A paying owner whose home still says 'pending' is let in
        $first->forceFill(['subscription_status' => 'pending', 'trial_ends_at' => null])->save();
        $owner->forceFill(['subscription_status' => 'active'])->save();
        $this->actingAs($owner->fresh())->withSession(['facility_id' => $first->id])->get(route('facility.patients.index'))->assertOk();

        // Provider Pro links to any number of homes
        $pro = User::forceCreate(['name' => 'Pro', 'email' => 'pro' . uniqid() . '@example.com', 'password' => Hash::make('x-pass-123456'), 'role' => 'provider', 'plan' => 'provider_pro', 'subscription_status' => 'active']);
        $this->assertSame(PHP_INT_MAX, $pro->providerFacilityLimit());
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
