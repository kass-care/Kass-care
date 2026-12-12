<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\CarePlan;
use App\Models\CareTaskCheck;
use App\Models\Client;
use App\Models\EmarAdministration;
use App\Models\Facility;
use App\Models\Invoice;
use App\Models\LegalAcceptance;
use App\Models\Medication;
use App\Models\User;
use App\Models\Visit;
use App\Notifications\CareNeedsAttention;
use App\Notifications\InvoiceIssued;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Dec 2026 upgrades: care checklists from the care plan, missed-care
 * alerts, and private-pay invoices to families.
 *   DB_CONNECTION=pgsql DB_DATABASE=kc_prod vendor/bin/phpunit tests/Feature/UpgradeJourneyTest.php
 */
class UpgradeJourneyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['security.two_factor.enabled' => false]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function home(): array
    {
        $tag = uniqid();
        $facility = Facility::forceCreate(['name' => "Cedar AFH {$tag}", 'subscription_status' => 'active', 'plan' => 'facility', 'phone' => '(360) 555-0101']);
        $owner = User::forceCreate(['name' => 'Olive Owner', 'email' => "olive{$tag}@example.com", 'password' => Hash::make('secret-pass-123'),
            'role' => 'admin', 'facility_id' => $facility->id, 'plan' => 'facility', 'subscription_status' => 'active']);
        LegalAcceptance::record($owner, 'baa', ['signer_title' => 'Owner', 'organization' => $facility->name]);
        $cg = User::forceCreate(['name' => 'Cal Giver', 'email' => "cal{$tag}@example.com", 'password' => Hash::make('secret-pass-123'),
            'role' => 'caregiver', 'facility_id' => $facility->id]);
        $client = Client::withoutGlobalScopes()->forceCreate(['name' => "Test Resident {$tag}", 'facility_id' => $facility->id, 'mrn' => 'T' . $tag]);

        return [$facility, $owner, $cg, $client, $tag];
    }

    private function activePlan(Facility $facility, Client $client): CarePlan
    {
        return CarePlan::create([
            'client_id' => $client->id, 'facility_id' => $facility->id, 'version' => 1, 'status' => 'active',
            'sections' => [
                'bathing' => ['support' => 'Standby assist in the shower, shower chair', 'how_often' => 'Tue and Fri mornings'],
                'mobility' => ['support' => 'Walker at all times; one staff for transfers', 'how_often' => 'Always'],
                'eating' => ['support' => '', 'needs' => 'Independent'],
            ],
        ]);
    }

    public function test_care_checklist_from_care_plan(): void
    {
        [$facility, $owner, $cg, $client] = $this->home();

        // No plan yet: friendly message, nothing to tick.
        $this->actingAs($cg)->get(route('caregiver.care-tasks.show', $client->id))->assertOk()->assertSee('no care plan tasks yet');

        $this->activePlan($facility, $client);
        $this->actingAs($cg = $cg->fresh());
        $this->get(route('caregiver.care-tasks.index'))->assertOk()->assertSee($client->name)->assertSee('0 of 2 done');
        $this->get(route('caregiver.care-tasks.show', $client->id))->assertOk()
            ->assertSee('Bathing')->assertSee('Standby assist in the shower')->assertSee('Mobility and transfers')
            ->assertDontSee('Eating and nutrition');

        // Refused without a note is not allowed.
        $this->post(route('caregiver.care-tasks.store', $client->id), ['status' => ['bathing' => 'refused']])
            ->assertSessionHasErrors('note.bathing');
        $this->assertSame(0, CareTaskCheck::where('client_id', $client->id)->count());

        $this->post(route('caregiver.care-tasks.store', $client->id), [
            'status' => ['bathing' => 'refused', 'mobility' => 'done', 'eating' => 'done', 'nope' => 'done'],
            'note' => ['bathing' => 'Said she was cold; offered again at 11'],
        ])->assertRedirect()->assertSessionHas('success');
        $this->assertSame(2, CareTaskCheck::where('client_id', $client->id)->count()); // unknown and empty-support tasks ignored
        $this->assertTrue(Alert::withoutGlobalScopes()->where('client_id', $client->id)->where('type', 'care_refused')->exists());
        $this->get(route('caregiver.care-tasks.show', $client->id))->assertSee('Refused')->assertSee('by Cal Giver');

        // The owner sees what was given.
        $this->actingAs($owner)->get(route('facility.care-tasks.index'))->assertOk()
            ->assertSee($client->name)->assertSee('1 of 2 done')->assertSee('Said she was cold');
        $this->get(route('facility.care-tasks.index', ['date' => 'not-a-date']))->assertOk();

        // Another home's caregiver cannot open this resident.
        [, , $otherCg] = $this->home();
        $this->actingAs($otherCg)->get(route('caregiver.care-tasks.show', $client->id))->assertNotFound();
        $this->post(route('caregiver.care-tasks.store', $client->id), ['status' => ['mobility' => 'done']])->assertNotFound();
    }

    public function test_missed_care_alerts(): void
    {
        Notification::fake();
        [$facility, $owner, $cg, $client] = $this->home();
        $tz = config('app.local_timezone');
        Carbon::setTestNow(Carbon::parse('2026-12-14 10:30', $tz)); // Monday 10:30 AM Pacific
        $today = '2026-12-14';

        // A 9:00 visit nobody checked in to, a 10:15 visit (not late yet), and a finished one.
        $late = Visit::withoutGlobalScopes()->forceCreate(['client_id' => $client->id, 'facility_id' => $facility->id, 'caregiver_id' => $cg->id,
            'visit_date' => $today, 'scheduled_start' => '09:00', 'status' => 'scheduled']);
        Visit::withoutGlobalScopes()->forceCreate(['client_id' => $client->id, 'facility_id' => $facility->id, 'caregiver_id' => $cg->id,
            'visit_date' => $today, 'scheduled_start' => '10:15', 'status' => 'scheduled']);
        Visit::withoutGlobalScopes()->forceCreate(['client_id' => $client->id, 'facility_id' => $facility->id, 'caregiver_id' => $cg->id,
            'visit_date' => $today, 'scheduled_start' => '08:00', 'status' => 'completed', 'check_in_time' => now()->subHours(2)]);

        // Morning med not signed (home uses the eMAR), noon med not due yet, PRN never flagged.
        $morning = Medication::forceCreate(['client_id' => $client->id, 'medication_name' => 'Metformin', 'dose' => '500 mg', 'prescribed_by' => $owner->id, 'status' => 'active', 'emar_times' => ['Morning', 'Noon']]);
        Medication::forceCreate(['client_id' => $client->id, 'medication_name' => 'Tylenol', 'prescribed_by' => $owner->id, 'status' => 'active', 'is_prn' => true, 'emar_times' => ['PRN']]);
        EmarAdministration::forceCreate(['facility_id' => $facility->id, 'client_id' => $client->id, 'medication_id' => $morning->id,
            'scheduled_date' => '2026-12-13', 'scheduled_time' => 'Morning', 'status' => 'given', 'caregiver_id' => $cg->id]);

        $this->artisan('kasscare:care-watch', ['--facility' => $facility->id])->assertSuccessful();

        $alerts = Alert::withoutGlobalScopes()->where('facility_id', $facility->id)->get();
        $this->assertSame(1, $alerts->where('type', 'late_visit')->count());
        $this->assertSame($late->id, (int) $alerts->firstWhere('type', 'late_visit')->visit_id);
        $this->assertSame(1, $alerts->where('type', 'missed_med')->count());
        $this->assertStringContainsString('Morning', $alerts->firstWhere('type', 'missed_med')->title);

        // Owner email says how many, with no names.
        Notification::assertSentTo($owner, CareNeedsAttention::class, function ($n) use ($client, $owner) {
            $text = implode(" ", $n->toMail($owner)->introLines) . CareNeedsAttention::summary('x', $n->lateVisits, $n->missedMeds);

            return $n->lateVisits === 1 && $n->missedMeds === 1 && ! str_contains($text, $client->name) && ! str_contains($text, 'Metformin');
        });

        // Running again does not repeat.
        $this->artisan('kasscare:care-watch', ['--facility' => $facility->id])->assertSuccessful();
        $this->assertSame(2, Alert::withoutGlobalScopes()->where('facility_id', $facility->id)->whereIn('type', ['late_visit', 'missed_med'])->count());

        // Signing the noon dose before 1 PM means no noon alert.
        EmarAdministration::forceCreate(['facility_id' => $facility->id, 'client_id' => $client->id, 'medication_id' => $morning->id,
            'scheduled_date' => $today, 'scheduled_time' => 'Noon', 'status' => 'given', 'caregiver_id' => $cg->id]);
        Carbon::setTestNow(Carbon::parse('2026-12-14 13:30', $tz));
        $this->artisan('kasscare:care-watch', ['--facility' => $facility->id])->assertSuccessful();
        $this->assertSame(1, Alert::withoutGlobalScopes()->where('facility_id', $facility->id)->where('type', 'missed_med')->count());
        $this->assertSame(2, Alert::withoutGlobalScopes()->where('facility_id', $facility->id)->where('type', 'late_visit')->count()); // the 10:15 visit is late now

        // Settings page: save, validate, turn off.
        $this->actingAs($owner)->get(route('facility.care-alerts.edit'))->assertOk()->assertSee('Missed-care alerts')->assertSee('No check-in');
        $times = ['Morning' => '07:30', 'Noon' => '12:00', 'Evening' => '17:00', 'Bedtime' => '20:30'];
        $this->put(route('facility.care-alerts.update'), ['enabled' => 1, 'emails' => 1, 'texts' => 1, 'alert_phone' => '12', 'late_minutes' => 20, 'med_grace_minutes' => 45, 'med_times' => $times])
            ->assertSessionHasErrors('alert_phone');
        $this->put(route('facility.care-alerts.update'), ['enabled' => 0, 'emails' => 1, 'texts' => 1, 'alert_phone' => '(206) 555-0100', 'late_minutes' => 20, 'med_grace_minutes' => 45, 'med_times' => $times])
            ->assertSessionHasNoErrors();
        $s = \App\Support\CareWatchSettings::for($facility->fresh());
        $this->assertFalse($s['enabled']);
        $this->assertSame('+12065550100', $s['alert_phone']);
        $this->assertSame('07:30', $s['med_times']['Morning']);
        $this->post(route('facility.care-alerts.test'))->assertRedirect()->assertSessionHas('success');

        // Turned off: nothing new.
        Visit::withoutGlobalScopes()->forceCreate(['client_id' => $client->id, 'facility_id' => $facility->id, 'caregiver_id' => $cg->id,
            'visit_date' => $today, 'scheduled_start' => '11:00', 'status' => 'scheduled']);
        $this->artisan('kasscare:care-watch', ['--facility' => $facility->id])->assertSuccessful();
        $this->assertSame(2, Alert::withoutGlobalScopes()->where('facility_id', $facility->id)->where('type', 'late_visit')->count());
    }

    public function test_private_pay_invoices(): void
    {
        Notification::fake();
        [$facility, $owner, , $client, $tag] = $this->home();
        $fam = User::forceCreate(['name' => 'Fay Family', 'email' => "fay{$tag}@example.com", 'password' => Hash::make('secret-pass-123'),
            'role' => 'family', 'facility_id' => $facility->id, 'client_id' => $client->id]);

        $this->actingAs($owner);
        $this->get(route('facility.invoices.index'))->assertOk()->assertSee('No invoices yet')->assertSee('Set up online payments');
        $this->get(route('facility.invoices.create'))->assertOk()->assertSee($client->name)->assertSee('Room, board and care');
        $this->get(route('facility.invoices.payments'))->assertOk()->assertSee('How it works');

        // Validation: a line is needed; a negative total is refused.
        $base = ['client_id' => $client->id, 'bill_to_name' => 'Fay Family', 'bill_to_email' => $fam->email, 'issue_date' => '2026-12-01', 'due_date' => '2026-12-15',
            'period_start' => '2026-12-01', 'period_end' => '2026-12-31'];
        $this->post(route('facility.invoices.store'), $base + ['items' => [['description' => '', 'qty' => 1, 'amount' => 5]]])->assertSessionHasErrors('items');
        $this->post(route('facility.invoices.store'), $base + ['items' => [['description' => 'Credit', 'qty' => 1, 'amount' => -5]]])->assertSessionHasErrors('items');

        $this->post(route('facility.invoices.store'), $base + ['items' => [
            ['description' => 'Room, board and care — December 2026', 'qty' => 1, 'amount' => '6500.00'],
            ['description' => 'Incontinence supplies', 'qty' => 2, 'amount' => '45.50'],
            ['description' => 'Family discount', 'qty' => 1, 'amount' => '-100'],
        ]])->assertRedirect()->assertSessionHas('success');
        $inv = Invoice::where('facility_id', $facility->id)->firstOrFail();
        $this->assertSame(649100, $inv->total_cents);
        $this->assertSame('draft', $inv->status);
        $this->assertSame('INV-1001', $inv->number);

        // Drafts are not public.
        $this->get(route('invoices.public', $inv->public_token))->assertNotFound();

        $this->get(route('facility.invoices.show', $inv))->assertOk()->assertSee('$6,491.00')->assertSee('Incontinence supplies');
        $this->post(route('facility.invoices.send', $inv))->assertSessionHas('success');
        Notification::assertSentTo(new AnonymousNotifiable, InvoiceIssued::class, function ($n, $ch, $notifiable) use ($fam, $client) {
            $mail = $n->toMail($notifiable);

            return $notifiable->routes['mail'] === $fam->email && ! str_contains(implode(' ', $mail->introLines), $client->name);
        });
        $inv->refresh();
        $this->assertSame('sent', $inv->status);

        // Family opens the link without signing in; no pay button until the home connects Stripe.
        auth()->logout();
        $this->get(route('invoices.public', $inv->public_token))->assertOk()->assertSee('INV-1001')->assertSee('$6,491.00')
            ->assertSee('Please pay')->assertDontSee('Pay securely online')->assertHeader('X-Robots-Tag');
        $this->post(route('invoices.public.pay', $inv->public_token))->assertForbidden();
        $this->get(route('invoices.public', 'short'))->assertNotFound();
        $this->get(route('invoices.public', str_repeat('x', 48)))->assertNotFound();
        $this->get(route('invoices.public.pdf', $inv->public_token))->assertOk()->assertHeader('content-type', 'application/pdf');

        // With Stripe ready, the button shows.
        $facility->forceFill(['stripe_connect_id' => 'acct_test', 'stripe_connect_ready' => true])->save();
        $this->get(route('invoices.public', $inv->public_token))->assertSee('Pay securely online');

        // The family member sees the bill in their portal.
        $this->actingAs($fam)->get(route('family.dashboard'))->assertOk()->assertSee('INV-1001')->assertSee('View and pay');

        // Another home cannot see it.
        [, $otherOwner] = $this->home();
        $this->actingAs($otherOwner)->get(route('facility.invoices.show', $inv))->assertNotFound();
        $this->post(route('facility.invoices.paid', $inv), ['method' => 'cash'])->assertNotFound();

        // Partial check, then the rest.
        $this->actingAs($owner);
        $this->post(route('facility.invoices.paid', $inv), ['method' => 'check', 'amount' => '99999'])->assertSessionHasErrors('amount');
        $this->post(route('facility.invoices.paid', $inv), ['method' => 'check', 'amount' => '491', 'reference' => 'Check 1042'])->assertSessionHas('success');
        $inv->refresh();
        $this->assertSame('sent', $inv->status);
        $this->assertSame(600000, $inv->balanceCents());
        $this->post(route('facility.invoices.void', $inv))->assertForbidden(); // has a payment
        $this->post(route('facility.invoices.paid', $inv), ['method' => 'bank'])->assertSessionHas('success');
        $inv->refresh();
        $this->assertSame('paid', $inv->status);
        $this->assertNotNull($inv->paid_at);
        $this->get(route('facility.invoices.index'))->assertOk()->assertSee('$6,491.00');

        // Copy to the current month (skips residents already billed this month).
        $tz = config('app.local_timezone');
        $inv->forceFill(['period_start' => now($tz)->startOfMonth()->subMonth()->toDateString()])->save();
        $this->post(route('facility.invoices.copy'))->assertRedirect()->assertSessionHas('success');
        $copy = Invoice::where('facility_id', $facility->id)->where('status', 'draft')->firstOrFail();
        $this->assertSame('INV-1002', $copy->number);
        $this->assertSame(649100, $copy->total_cents);
        $this->assertStringContainsString(now($tz)->format('F Y'), $copy->items[0]['description']);
        $this->post(route('facility.invoices.copy'))->assertSessionHas('error');

        // Edit then void a draft.
        $this->get(route('facility.invoices.edit', $copy))->assertOk();
        $this->put(route('facility.invoices.update', $copy), $base + ['items' => [['description' => 'Care', 'qty' => 1, 'amount' => '10']]])->assertSessionHasNoErrors();
        $this->assertSame(1000, $copy->fresh()->total_cents);
        $this->post(route('facility.invoices.void', $copy))->assertSessionHas('success');
        $this->assertSame('void', $copy->fresh()->status);

        // Connect webhook without a secret is ignored safely; with a bad signature it is refused.
        $this->postJson('/stripe/connect-webhook', ['type' => 'checkout.session.completed'])->assertOk();
        config(['services.stripe.connect_webhook' => 'whsec_test']);
        $this->postJson('/stripe/connect-webhook', ['type' => 'checkout.session.completed'], ['Stripe-Signature' => 'bad'])->assertStatus(400);
    }

    public function test_stripe_session_marks_invoice_paid(): void
    {
        [$facility, , , $client] = $this->home();
        $facility->forceFill(['stripe_connect_id' => 'acct_x', 'stripe_connect_ready' => true])->save();
        $inv = Invoice::create(['facility_id' => $facility->id, 'client_id' => $client->id, 'number' => 'INV-1', 'bill_to_name' => 'A',
            'issue_date' => now()->toDateString(), 'items' => [['description' => 'Care', 'qty' => 1, 'unit_cents' => 5000]], 'total_cents' => 5000, 'status' => 'sent']);

        $session = (object) ['payment_status' => 'unpaid', 'amount_total' => 5000, 'payment_intent' => null, 'metadata' => (object) ['kasscare_invoice_id' => $inv->id]];
        \App\Support\StripeConnect::applySession($inv->fresh(), $session);
        $this->assertSame('sent', $inv->fresh()->status); // bank payment still processing

        $wrong = (object) ['payment_status' => 'paid', 'amount_total' => 5000, 'payment_intent' => null, 'metadata' => (object) ['kasscare_invoice_id' => $inv->id + 999]];
        \App\Support\StripeConnect::applySession($inv->fresh(), $wrong);
        $this->assertSame('sent', $inv->fresh()->status);

        $session->payment_status = 'paid';
        \App\Support\StripeConnect::applySession($inv->fresh(), $session);
        $this->assertSame('paid', $inv->fresh()->status);
        \App\Support\StripeConnect::applySession($inv->fresh(), $session); // twice is harmless
        $this->assertSame(5000, $inv->fresh()->amount_paid_cents);
    }
}
