<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\Client;
use App\Models\EmarAdministration;
use App\Models\Facility;
use App\Models\LegalAcceptance;
use App\Models\Medication;
use App\Models\User;
use App\Support\MedStock;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** PRN follow-up, medicine stock and refills, controlled-medicine counts. */
class AdvancedEmarTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['security.two_factor.enabled' => false]);
        Notification::fake();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function home(): array
    {
        $tag = uniqid();
        $f = Facility::forceCreate(['name' => "Med Home {$tag}", 'subscription_status' => 'active', 'plan' => 'facility']);
        $owner = User::forceCreate(['name' => 'Owen Owner', 'email' => "owen{$tag}@example.com", 'password' => Hash::make('secret-pass-123'),
            'role' => 'admin', 'facility_id' => $f->id, 'plan' => 'facility', 'subscription_status' => 'active']);
        LegalAcceptance::record($owner, 'baa', ['signer_title' => 'Owner', 'organization' => $f->name]);
        $cg = User::forceCreate(['name' => 'Cleo Giver', 'email' => "cleo{$tag}@example.com", 'password' => Hash::make('secret-pass-123'),
            'role' => 'caregiver', 'facility_id' => $f->id]);
        $c = Client::withoutGlobalScopes()->forceCreate(['name' => "Resident {$tag}", 'facility_id' => $f->id, 'mrn' => 'M' . $tag]);
        $daily = Medication::forceCreate(['client_id' => $c->id, 'medication_name' => 'Metoprolol', 'dose' => '25 mg', 'status' => 'active',
            'prescribed_by' => $owner->id, 'emar_times' => ['Morning', 'Bedtime']]);
        $prn = Medication::forceCreate(['client_id' => $c->id, 'medication_name' => 'Oxycodone', 'dose' => '5 mg', 'status' => 'active',
            'prescribed_by' => $owner->id, 'is_prn' => true, 'emar_times' => ['PRN']]);

        return [$f, $owner, $cg, $c, $daily, $prn];
    }

    public function test_stock_goes_down_with_doses_and_refills_are_flagged(): void
    {
        [$f, $owner, $cg, $c, $daily] = $this->home();

        $this->actingAs($owner)->get(route('facility.med-stock.index'))->assertOk()->assertSee('Metoprolol')->assertSee('Not tracked');
        $this->put(route('facility.med-stock.update', $daily->id), ['units_per_dose' => 1, 'refill_days' => 7, 'stock_on_hand' => 30])->assertSessionHasNoErrors();
        $daily->refresh();
        $this->assertSame(30, $daily->stock_on_hand);
        $this->assertSame(15, MedStock::daysLeft($daily));

        $this->actingAs($cg);
        $this->post(route('caregiver.emar.administer', $daily->id), ['scheduled_time' => 'Morning', 'status' => 'given'])->assertSessionHas('success');
        $this->assertSame(29, $daily->fresh()->stock_on_hand);
        $this->post(route('caregiver.emar.administer', $daily->id), ['scheduled_time' => 'Morning', 'status' => 'given']); // re-sign: no double count
        $this->assertSame(29, $daily->fresh()->stock_on_hand);
        $this->post(route('caregiver.emar.administer', $daily->id), ['scheduled_time' => 'Morning', 'status' => 'held']); // corrected: put back
        $this->assertSame(30, $daily->fresh()->stock_on_hand);
        $this->get(route('caregiver.emar.index'))->assertOk()->assertSee('On hand')->assertSee('15 days');

        // Refills
        $this->actingAs($owner);
        $this->post(route('facility.med-stock.movement', $daily->id), ['type' => 'received', 'quantity' => 60, 'note' => 'Rx 123'])->assertSessionHas('success');
        $this->assertSame(90, $daily->fresh()->stock_on_hand);
        $this->put(route('facility.med-stock.update', $daily->id), ['units_per_dose' => 1, 'refill_days' => 7, 'stock_on_hand' => 6]);
        $this->assertTrue(MedStock::needsRefill($daily->fresh()));
        $this->get(route('facility.med-stock.index'))->assertSee('Order these from the pharmacy');
        $this->artisan('kasscare:care-watch', ['--facility' => $f->id])->assertSuccessful();
        $this->artisan('kasscare:care-watch', ['--facility' => $f->id])->assertSuccessful();
        $this->assertSame(1, Alert::withoutGlobalScopes()->where('facility_id', $f->id)->where('type', 'refill_due')->count());

        // Another home cannot touch it.
        [, $other] = $this->home();
        $this->actingAs($other)->put(route('facility.med-stock.update', $daily->id), ['units_per_dose' => 1, 'refill_days' => 7])->assertNotFound();
    }

    public function test_prn_needs_a_reason_and_a_follow_up(): void
    {
        [$f, $owner, $cg, $c, , $prn] = $this->home();
        $this->actingAs($cg);
        $this->post(route('caregiver.emar.administer', $prn->id), ['scheduled_time' => 'PRN', 'status' => 'given'])->assertSessionHasErrors('prn_reason');
        $this->post(route('caregiver.emar.administer', $prn->id), ['scheduled_time' => 'PRN', 'status' => 'given', 'prn_reason' => 'Knee pain 6/10'])->assertSessionHas('success');
        $this->post(route('caregiver.emar.administer', $prn->id), ['scheduled_time' => 'PRN', 'status' => 'given', 'prn_reason' => 'Pain again 5/10']);
        $doses = EmarAdministration::where('medication_id', $prn->id)->orderBy('id')->get();
        $this->assertCount(2, $doses); // each as-needed dose is its own record
        $this->get(route('caregiver.emar.index'))->assertOk()->assertSee('Knee pain 6/10')->assertSee('Did the as-needed medicine work?');

        $this->post(route('caregiver.emar.prn-followup', $doses[0]->id), ['prn_effect' => 'effective', 'prn_effect_note' => 'Resting comfortably'])->assertSessionHas('success');
        $this->assertSame('effective', $doses[0]->fresh()->prn_effect);

        // Nobody answered the second one: an alert after the follow-up time plus an hour.
        Carbon::setTestNow(now()->addHours(3));
        $this->artisan('kasscare:care-watch', ['--facility' => $f->id])->assertSuccessful();
        $alerts = Alert::withoutGlobalScopes()->where('facility_id', $f->id)->where('type', 'prn_followup')->get();
        $this->assertCount(1, $alerts);
        Carbon::setTestNow();

        $this->actingAs($owner)->get(route('facility.med-stock.index'))->assertSee('Knee pain 6/10')->assertSee('Worked')->assertSee('Not recorded');

        // Another home's caregiver cannot answer it.
        [, , $otherCg] = $this->home();
        $this->actingAs($otherCg)->post(route('caregiver.emar.prn-followup', $doses[1]->id), ['prn_effect' => 'effective'])->assertForbidden();
    }

    public function test_controlled_medicine_counts(): void
    {
        [$f, $owner, $cg, $c, , $prn] = $this->home();
        $this->actingAs($owner)->put(route('facility.med-stock.update', $prn->id), ['is_controlled' => 1, 'units_per_dose' => 1, 'refill_days' => 7, 'stock_on_hand' => 20]);
        $prn->refresh();
        $this->assertTrue($prn->is_controlled);

        $this->actingAs($cg);
        $this->post(route('caregiver.emar.administer', $prn->id), ['scheduled_time' => 'PRN', 'status' => 'given', 'prn_reason' => 'Back pain']);
        $this->assertSame(19, $prn->fresh()->stock_on_hand);

        $this->get(route('caregiver.emar.index'))->assertSee('Controlled medicine count');
        $this->get(route('caregiver.emar.count'))->assertOk()->assertSee('Oxycodone')->assertDontSee('On hand'); // blind count: the expected number is not shown
        $this->post(route('caregiver.emar.count.store'), ['counted' => [$prn->id => 19]])->assertSessionHasErrors('witness_name');
        $this->post(route('caregiver.emar.count.store'), ['witness_name' => 'Nia Night', 'counted' => [$prn->id => 19]])->assertSessionHas('success');
        $this->assertSame(0, Alert::withoutGlobalScopes()->where('facility_id', $f->id)->where('type', 'count_discrepancy')->count());

        $this->post(route('caregiver.emar.count.store'), ['witness_name' => 'Nia Night', 'counted' => [$prn->id => 17], 'note' => [$prn->id => 'Two missing']])->assertSessionHas('error');
        $this->assertSame(1, Alert::withoutGlobalScopes()->where('facility_id', $f->id)->where('type', 'count_discrepancy')->count());
        $this->assertSame(17, $prn->fresh()->stock_on_hand);

        // Owner: wasting a controlled medicine needs a witness; the log shows everything.
        $this->actingAs($owner);
        $this->post(route('facility.med-stock.movement', $prn->id), ['type' => 'wasted', 'quantity' => 1])->assertSessionHasErrors('witness_name');
        $this->post(route('facility.med-stock.movement', $prn->id), ['type' => 'wasted', 'quantity' => 1, 'witness_name' => 'Nurse Amy', 'note' => 'Dropped'])->assertSessionHas('success');
        $this->post(route('facility.med-stock.count', $prn->id), ['counted' => 16, 'witness_name' => 'Nurse Amy'])->assertSessionHas('success');
        $this->get(route('facility.med-stock.index'))->assertOk()->assertSee('Did not match')->assertSee('Wasted / destroyed')->assertSee('Nurse Amy');
        $this->assertSame(6, DB::table('medication_stock_events')->where('medication_id', $prn->id)->count());

        // The resident's inspection binder has the PRN results and the controlled log.
        $this->get(route('facility.inspection.resident', $c->id))->assertOk()->assertHeader('content-type', 'application/pdf');
    }
}
