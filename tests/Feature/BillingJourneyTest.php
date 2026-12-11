<?php

namespace Tests\Feature;

use App\Models\Claim;
use App\Models\Client;
use App\Models\Facility;
use App\Models\PatientInsurance;
use App\Models\ProviderNote;
use App\Models\User;
use App\Models\Visit;
use App\Services\Billing\Claim837P;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * End-to-end provider billing journey: billing profile, patient insurance,
 * claim creation, 837P file, privacy between providers, payments, fix &
 * resend, Claim.MD sync (faked), the HIPAA safety switch, auto log-out,
 * patient access log and two-step login.
 *
 * Needs a throwaway PostgreSQL test database (the migrations are PostgreSQL
 * only); it does not roll back, so never point it at real data.
 */
class BillingJourneyTest extends TestCase
{
    // throwaway test database: no transaction wrapper

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function provider(array $extra = []): User
    {
        $u = User::forceCreate(array_merge([
            'name' => 'Grace Wanjiru',
            'email' => 'grace' . uniqid() . '@example.com',
            'password' => Hash::make('secret-pass-123'),
            'role' => 'provider',
            'plan' => 'provider_pro',
            'subscription_status' => 'active',
        ], $extra));
        \App\Models\LegalAcceptance::record($u, 'baa', ['signer_title' => 'Physician', 'organization' => 'Test practice']);

        return $u;
    }

    private function world(): array
    {
        $provider = $this->provider();
        $facility = Facility::forceCreate(['name' => 'Test AFH', 'subscription_status' => 'active']);
        DB::table('facility_provider')->insert(['facility_id' => $facility->id, 'provider_id' => $provider->id, 'created_at' => now(), 'updated_at' => now()]);
        $client = Client::withoutGlobalScopes()->forceCreate(['name' => 'Mary Ann Otieno', 'facility_id' => $facility->id, 'provider_id' => $provider->id, 'date_of_birth' => '1944-03-02', 'gender' => 'female']);
        $visit = Visit::forceCreate(['client_id' => $client->id, 'facility_id' => $facility->id, 'provider_id' => $provider->id, 'visit_date' => now()->subDays(3)->toDateString(), 'status' => 'completed']);
        $note = ProviderNote::forceCreate(['visit_id' => $visit->id, 'client_id' => $client->id, 'provider_id' => $provider->id, 'status' => 'signed', 'signed_at' => now()->subDays(3), 'note' => 'Assessment: hypertension stable. Plan: continue meds.']);

        return compact('provider', 'facility', 'client', 'visit', 'note');
    }

    public function test_full_billing_journey(): void
    {
        ['provider' => $p, 'client' => $c, 'note' => $note] = $this->world();
        $this->actingAs($p);

        // Billing home shows the unbilled visit and the profile reminder
        $this->get(route('provider.billing.home'))->assertOk()
            ->assertSee('Money left on the table')->assertSee('Mary Ann Otieno')->assertSee('Finish your billing profile');

        // Billing profile: bad NPI rejected, good one saved, Tax ID encrypted
        $this->get(route('provider.billing.profile'))->assertOk();
        $this->put(route('provider.billing.profile.update'), ['billing_name' => 'Grace Wanjiru', 'npi' => '1234567890', 'tax_id' => '12-3456789', 'billing_address' => '1 Main St', 'billing_city' => 'Vancouver', 'billing_state' => 'WA', 'billing_zip' => '98686'])
            ->assertSessionHasErrors('npi');
        $this->put(route('provider.billing.profile.update'), ['billing_name' => 'Grace Wanjiru', 'npi' => '1234567893', 'tax_id' => '12-3456789', 'billing_address' => '1 Main St', 'billing_city' => 'Vancouver', 'billing_state' => 'wa', 'billing_zip' => '98686', 'fees' => ['99349' => '185.50']])
            ->assertSessionHasNoErrors();
        $p->refresh();
        $this->assertSame('123456789', $p->tax_id);
        $this->assertNotSame('123456789', DB::table('users')->where('id', $p->id)->value('tax_id'), 'Tax ID must be stored encrypted');
        $this->assertSame(185.5, $p->feeFor('99349'));
        $this->assertSame([], $p->billingProblems());

        // Patient insurance
        $this->get(route('provider.insurance.index', $c))->assertOk()->assertSee('Add insurance');
        $this->post(route('provider.insurance.store', $c), ['priority' => 'primary', 'plan_type' => 'medicaid', 'payer_name' => 'Washington Apple Health', 'payer_id' => 'WAMCD', 'member_id' => ' abc123 ', 'subscriber_relationship' => 'self', 'subscriber_address' => '1 Care Ln', 'subscriber_city' => 'Vancouver', 'subscriber_state' => 'wa', 'subscriber_zip' => '98686'])
            ->assertSessionHasNoErrors();
        $ins = PatientInsurance::where('client_id', $c->id)->firstOrFail();
        $this->assertSame('ABC123', $ins->member_id);
        $this->get(route('provider.insurance.index', $c))->assertOk()->assertSee('Check coverage now');

        // Coverage check in test mode explains why it is off
        $this->post(route('provider.insurance.check', [$c, $ins]))->assertSessionHas('error');

        // Coding screen and claim creation (level chosen by provider)
        $this->get(route('provider.coding.assistant', $note->id))->assertOk()->assertSee('Create Draft Claim');
        $this->post(route('provider.claims.generate', $note->id), ['patient_type' => 'established', 'mdm_level' => 'moderate', 'pos_code' => '14', 'icd_codes' => 'I10, E11.9'])
            ->assertSessionHasNoErrors();
        $claim = Claim::where('provider_note_id', $note->id)->firstOrFail();
        $this->assertSame('99349', $claim->cpt_code);
        $this->assertEquals(185.5, (float) $claim->billed_amount);
        $this->assertSame($ins->id, $claim->patient_insurance_id);
        $this->assertSame([], $claim->fresh()->healthProblems());

        // Second claim for the same note is refused
        $this->post(route('provider.claims.generate', $note->id), ['patient_type' => 'established', 'mdm_level' => 'moderate', 'pos_code' => '14', 'icd_codes' => 'I10'])
            ->assertRedirect(route('provider.claims.show', $claim->id));
        $this->assertSame(1, Claim::where('provider_note_id', $note->id)->count());

        // Claim page, 837 download
        $this->get(route('provider.claims.show', $claim->id))->assertOk()->assertSee('Claim Health Check')->assertSee('Download claim file');
        $file = $this->get(route('provider.claims.download837', $claim->id))->assertOk()->getContent();
        $this->assertStringStartsWith('ISA*00*', $file);
        $this->assertStringContainsString('NM1*85*1*WANJIRU*GRACE****XX*1234567893~', $file);
        $this->assertStringContainsString('REF*EI*123456789~', $file);
        $this->assertStringContainsString('NM1*IL*1*OTIENO*MARY ANN****MI*ABC123~', $file);
        $this->assertStringContainsString('NM1*PR*2*WASHINGTON APPLE HEALTH*****PI*WAMCD~', $file);
        $this->assertStringContainsString('CLM*' . $claim->claim_number . '*185.5***14:B:1*Y*A*Y*Y~', $file);
        $this->assertStringContainsString('HI*ABK:I10*ABF:E119~', $file);
        $this->assertStringContainsString('SV1*HC:99349*185.5*UN*1***1:2~', $file);
        $this->assertStringContainsString('DMG*D8*19440302*F~', $file);
        // segment count in SE matches
        preg_match('/ST\*837.*?SE\*(\d+)\*0001~/s', $file, $m);
        $between = substr($file, strpos($file, 'ST*837'), strpos($file, 'SE*') - strpos($file, 'ST*837'));
        $this->assertSame((int) $m[1], substr_count($between, '~') + 1);

        // Send (test mode), record payment
        $this->post(route('provider.claims.submit', $claim->id))->assertSessionHas('success');
        $claim->refresh();
        $this->assertSame('submitted', $claim->status);
        $this->assertTrue($claim->is_test);
        $this->post(route('provider.claims.markPaid', $claim->id), ['paid_amount' => '150.25', 'adjustment_amount' => '35.25', 'payment_date' => now()->toDateString(), 'payment_reference' => 'EFT123'])
            ->assertSessionHasNoErrors();
        $this->assertEquals(150.25, (float) $claim->fresh()->paid_amount);

        // Billing home no longer lists the visit as unbilled
        $this->get(route('provider.billing.home'))->assertOk()->assertDontSee('Finish your billing profile')->assertSee('Nothing left to bill');
    }

    public function test_denied_claim_fix_and_resend(): void
    {
        ['provider' => $p, 'note' => $note] = $this->world();
        $this->actingAs($p);
        $claim = Claim::forceCreate(['provider_id' => $p->id, 'provider_note_id' => $note->id, 'client_id' => $note->client_id, 'claim_number' => 'CLM-D' . strtoupper(substr(uniqid(), -7)), 'status' => 'denied', 'denial_reason' => 'Coverage inactive', 'icd_codes' => ['I10'], 'cpt_code' => '99349', 'pos_code' => '14']);
        $this->get(route('provider.claims.show', $claim->id))->assertOk()->assertSee('Fix &amp; resend', false);
        $this->post(route('provider.claims.reopen', $claim->id))->assertSessionHas('success');
        $claim->refresh();
        $this->assertSame('draft', $claim->status);
        $this->assertSame(1, (int) $claim->resubmission_count);
        $this->assertStringContainsString('Coverage inactive', $claim->billing_notes);
    }

    public function test_other_provider_cannot_see_claim_or_insurance(): void
    {
        ['client' => $c, 'note' => $note, 'provider' => $p] = $this->world();
        $claim = Claim::forceCreate(['provider_id' => $p->id, 'provider_note_id' => $note->id, 'client_id' => $c->id, 'claim_number' => 'CLM-P' . strtoupper(substr(uniqid(), -7)), 'status' => 'draft', 'icd_codes' => ['I10'], 'cpt_code' => '99349', 'pos_code' => '14']);
        $stranger = $this->provider(['name' => 'Other Doc']);
        $this->actingAs($stranger);
        $this->get(route('provider.claims.show', $claim->id))->assertNotFound();
        $this->get(route('provider.insurance.index', $c))->assertNotFound();
    }

    public function test_live_sync_posts_payment_from_era(): void
    {
        ['provider' => $p, 'note' => $note, 'client' => $c] = $this->world();
        $n1 = 'CLM-L' . strtoupper(substr(uniqid(), -7));
        $n2 = 'CLM-R' . strtoupper(substr(uniqid(), -7));
        $claim = Claim::forceCreate(['provider_id' => $p->id, 'provider_note_id' => $note->id, 'client_id' => $c->id, 'claim_number' => $n1, 'status' => 'submitted', 'is_test' => false, 'icd_codes' => ['I10'], 'cpt_code' => '99349', 'pos_code' => '14', 'billed_amount' => 185.5]);
        $reject = Claim::forceCreate(['provider_id' => $p->id, 'client_id' => $c->id, 'claim_number' => $n2, 'status' => 'submitted', 'is_test' => false, 'icd_codes' => ['I10'], 'cpt_code' => '99349', 'pos_code' => '14']);

        config(['billing.clearinghouse_mode' => 'live', 'billing.baa_signed' => true, 'billing.claimmd.account_key' => 'test-key']);
        Http::fake([
            'svc.claim.md/services/response/' => Http::response(['result' => ['last_responseid' => '77', 'claim' => [
                ['claimid' => 'x', 'pcn' => $n1, 'status' => 'A', 'payer_icn' => 'ICN555', 'messages' => [['message' => 'Claim acknowledged', 'status' => 'A']]],
                ['claimid' => 'y', 'pcn' => $n2, 'status' => 'R', 'messages' => [['message' => 'Invalid member ID', 'status' => 'R']]],
            ]]]),
            'svc.claim.md/services/eralist/' => Http::response(['result' => ['era' => [['eraid' => '9001', 'check_number' => 'EFT9', 'paid_date' => '12-05-2026']]]]),
            'svc.claim.md/services/eradata/' => Http::response(['result' => ['claim' => [['pcn' => $n1, 'status_code' => '1', 'total_paid' => '140.00', 'payer_icn' => 'ICN555', 'charge' => [['adjustment' => [['group' => 'CO', 'code' => '45', 'amount' => '30.50'], ['group' => 'PR', 'code' => '2', 'amount' => '15.00']]]]]]]]),
        ]);

        $this->artisan('kasscare:clearinghouse-sync')->assertSuccessful();

        $claim->refresh();
        $this->assertSame('paid', $claim->status);
        $this->assertEquals(140.0, (float) $claim->paid_amount);
        $this->assertEquals(30.5, (float) $claim->adjustment_amount);
        $this->assertEquals(15.0, (float) $claim->patient_responsibility);
        $this->assertSame('EFT9', $claim->payment_reference);
        $this->assertSame('2026-12-05', $claim->payment_date->toDateString());

        $reject->refresh();
        $this->assertSame('denied', $reject->status);
        $this->assertStringContainsString('Invalid member ID', $reject->clearinghouse_message);
        $this->assertSame('77', \App\Models\IntegrationState::get('claimmd.last_responseid'));
    }

    public function test_safety_switch_keeps_test_mode_without_baa(): void
    {
        config(['billing.clearinghouse_mode' => 'live', 'billing.baa_signed' => false, 'billing.claimmd.account_key' => 'k']);
        $service = app(\App\Services\ClearinghouseService::class);
        $this->assertFalse($service->isLive());
        $this->assertStringContainsString('HIPAA', $service->whyNotLive());
    }

    public function test_idle_timer_and_access_log_and_two_factor(): void
    {
        ['provider' => $p, 'client' => $c] = $this->world();
        $this->actingAs($p);

        // Timer injected into signed-in pages; patient view logged once
        $html = $this->get(route('provider.patients.workspace', $c->id))->assertOk()->getContent();
        $this->assertStringContainsString('id="kc-idle-timer"', $html);
        $this->get(route('provider.patients.workspace', $c->id))->assertOk();
        $this->assertSame(1, \App\Models\Activity::where('action', 'viewed_patient')->where('client_id', $c->id)->where('user_id', $p->id)->count());

        // Idle too long: signed out
        $this->withSession(['last_activity_at' => time() - 3600])->get(route('provider.billing.home'))->assertRedirect(route('login'));
    }

    public function test_two_factor_flow(): void
    {
        config(['security.two_factor.enabled' => true]);
        \Illuminate\Support\Facades\Mail::fake();
        $p = $this->provider();
        $this->actingAs($p);

        $this->get(route('provider.billing.home'))->assertRedirect(route('two-factor.show'));
        $this->get(route('two-factor.show'))->assertOk()->assertSee('Check your email');
        $p->refresh();
        $this->assertNotNull($p->two_factor_code);

        $this->post(route('two-factor.verify'), ['code' => '000000'])->assertSessionHasErrors('code');

        // set a known code
        $p->forceFill(['two_factor_code' => Hash::make('123456'), 'two_factor_expires_at' => now()->addMinutes(5), 'two_factor_attempts' => 0])->save();
        $this->post(route('two-factor.verify'), ['code' => '123456', 'remember_device' => '1'])->assertRedirect();
        $this->get(route('provider.billing.home'))->assertOk();
    }
}
