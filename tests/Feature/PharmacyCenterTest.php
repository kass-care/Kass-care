<?php

namespace Tests\Feature;

use App\Models\Caregiver;
use App\Models\Client;
use App\Models\Facility;
use App\Models\LegalAcceptance;
use App\Models\Medication;
use App\Models\PharmacyOrder;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Home ⇄ provider ⇄ pharmacy, end to end, and nobody else can see it. */
class PharmacyCenterTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['security.two_factor.enabled' => false, 'mail.default' => 'array']);
    }

    private function home(string $tag): array
    {
        $u = fn (array $a) => User::forceCreate(array_merge(['password' => Hash::make('secret-pass-123'), 'subscription_status' => 'active', 'email_verified_at' => now()], $a));
        $f = Facility::forceCreate(['name' => "Home {$tag}", 'subscription_status' => 'active', 'plan' => 'facility', 'phone' => '360-555-0100', 'address' => '1 Test St']);
        $admin = $u(['name' => "Owner {$tag}", 'email' => "owner{$tag}@example.com", 'role' => 'admin', 'facility_id' => $f->id, 'plan' => 'facility']);
        $prov = $u(['name' => "Dr {$tag}", 'email' => "prov{$tag}@example.com", 'role' => 'provider', 'plan' => 'provider_pro', 'npi' => '1234567890']);
        foreach ([$admin, $prov] as $o) {
            LegalAcceptance::record($o, 'baa', ['signer_title' => 'Owner', 'organization' => $f->name]);
        }
        DB::table('facility_provider')->insert(['facility_id' => $f->id, 'provider_id' => $prov->id, 'created_at' => now(), 'updated_at' => now()]);
        $cgU = $u(['name' => "Caregiver {$tag}", 'email' => "cg{$tag}@example.com", 'role' => 'caregiver', 'facility_id' => $f->id]);
        Caregiver::withoutGlobalScopes()->forceCreate(['user_id' => $cgU->id, 'facility_id' => $f->id, 'name' => $cgU->name, 'email' => $cgU->email, 'status' => 'Active']);
        $c = Client::withoutGlobalScopes()->forceCreate(['name' => "Amani Testresident {$tag}", 'facility_id' => $f->id, 'provider_id' => $prov->id, 'date_of_birth' => '1940-02-03', 'allergies' => 'Penicillin']);
        $med = Medication::create(['client_id' => $c->id, 'medication_name' => 'Metformin', 'dose' => '500 mg', 'frequency' => 'Twice daily', 'status' => 'active',
            'approval_status' => 'approved', 'prescribed_by' => $prov->id, 'emar_times' => ['Morning', 'Evening'], 'stock_on_hand' => 3, 'units_per_dose' => 1, 'refill_days' => 7]);

        return compact('f', 'admin', 'prov', 'cgU', 'c', 'med');
    }

    private function sentMail(): array
    {
        return collect(app('mailer')->getSymfonyTransport()->messages())->map(fn ($m) => [
            'to' => $m->getEnvelope()->getRecipients()[0]->getAddress(),
            'subject' => $m->getOriginalMessage()->getSubject(),
            'body' => $m->getOriginalMessage()->getTextBody() ?? (string) $m->getOriginalMessage()->getBody()->bodyToString(),
        ])->all();
    }

    public function test_refill_journey_home_provider_pharmacy(): void
    {
        $tag = uniqid();
        $a = $this->home("A{$tag}");
        $b = $this->home("B{$tag}");
        $owner = fn () => $this->actingAs($a['admin'])->withSession(['facility_id' => $a['f']->id]);
        $prov = fn () => $this->actingAs($a['prov'])->withSession(['facility_id' => $a['f']->id]);

        // Owner saves the usual pharmacy
        $owner()->post(route('facility.pharmacies.store'), ['name' => 'Hazel Dell Pharmacy', 'email' => 'rx@hazel.example', 'fax' => '360-555-0199', 'is_default' => '1'])->assertRedirect();
        $owner()->get(route('facility.pharmacies.index'))->assertOk()->assertSee('Hazel Dell Pharmacy');
        $owner()->get(route('facility.pharmacy.index'))->assertOk();
        $owner()->get(route('facility.pharmacy.create', ['medication_id' => $a['med']->id, 'mode' => 'refill']))->assertOk()->assertSee('Metformin')->assertSee('Penicillin');

        // 1. Home asks the provider for a refill
        $owner()->post(route('facility.pharmacy.store'), [
            'client_id' => $a['c']->id, 'order_type' => 'refill', 'route_to' => 'provider', 'medication_id' => $a['med']->id,
            'medication_name' => 'Metformin', 'dosage' => '500 mg', 'quantity' => 60, 'request_note' => 'Only 3 left',
        ])->assertRedirect();
        $order = PharmacyOrder::where('client_id', $a['c']->id)->latest('id')->firstOrFail();
        $this->assertSame('requested', $order->status);
        $this->assertSame($a['f']->id, (int) $order->facility_id);
        $this->assertSame('Hazel Dell Pharmacy', $order->pharmacy_name);

        // 2. Provider sees it, signs it and emails the pharmacy a secure link
        $prov()->get(route('provider.pharmacy.index'))->assertOk()->assertSee('Metformin');
        $prov()->get(route('provider.pharmacy.show', $order->id))->assertOk()->assertSee('Only 3 left');
        $prov()->get(route('provider.pharmacy.edit', $order->id))->assertOk();
        $prov()->put(route('provider.pharmacy.update', $order->id), ['medication_id' => $a['med']->id, 'medication_name' => 'Metformin', 'dosage' => '500 mg',
            'frequency' => 'Twice daily', 'quantity' => 60, 'refills' => 2, 'sign' => '1'])->assertRedirect();
        $this->assertSame('pending', $order->fresh()->status);
        $this->assertNotNull($order->fresh()->signed_at);
        $prov()->post(route('provider.pharmacy.send', $order->id), ['via' => 'email'])->assertRedirect();
        $order->refresh();
        $this->assertSame('sent', $order->status);
        $this->assertNotNull($order->public_token);

        // Emails carry no resident name and no medicine
        $mails = $this->sentMail();
        $toPharmacy = collect($mails)->firstWhere('to', 'rx@hazel.example');
        $this->assertNotNull($toPharmacy);
        $this->assertStringContainsString('/rx/', $toPharmacy['body']);
        foreach ($mails as $m) {
            $this->assertStringNotContainsString('Amani', $m['subject'] . $m['body']);
            $this->assertStringNotContainsString('Metformin', $m['subject'] . $m['body']);
        }

        // 3. Pharmacy opens its page, answers, reports a problem
        auth()->logout();
        $this->flushSession();
        $this->get(route('pharmacy.portal', $order->public_token))->assertOk()->assertSee('Metformin')->assertSee('Penicillin')->assertSee($a['f']->name);
        $this->assertNotNull($order->fresh()->pharmacy_seen_at);
        $this->post(route('pharmacy.portal.act', $order->public_token), ['action' => 'received'])->assertSessionHasErrors('pharmacist');
        $this->post(route('pharmacy.portal.act', $order->public_token), ['action' => 'received', 'pharmacist' => 'Sam Lee'])->assertRedirect();
        $this->post(route('pharmacy.portal.act', $order->public_token), ['action' => 'problem', 'problem' => 'prior_auth', 'note' => 'Need PA', 'pharmacist' => 'Sam Lee'])->assertRedirect();
        $this->assertSame('problem', $order->fresh()->status);
        $this->get(route('pharmacy.portal.pdf', $order->public_token))->assertOk();
        $this->get(route('pharmacy.portal', 'x' . str_repeat('y', 47)))->assertNotFound();

        // Provider fixes it and sends again (fax this time)
        $prov()->get(route('provider.pharmacy.index', ['tab' => 'action']))->assertOk()->assertSee('Metformin');
        $prov()->put(route('provider.pharmacy.update', $order->id), ['medication_name' => 'Metformin', 'dosage' => '500 mg', 'medication_id' => $a['med']->id, 'quantity' => 60, 'sign' => '1'])->assertRedirect();
        $prov()->post(route('provider.pharmacy.send', $order->id), ['via' => 'fax'])->assertRedirect();
        $prov()->post(route('provider.pharmacy.note', $order->id), ['note' => 'PA approved'])->assertRedirect();

        auth()->logout();
        $this->post(route('pharmacy.portal.act', $order->fresh()->public_token), ['action' => 'delivered', 'pharmacist' => 'Sam Lee'])->assertRedirect();
        $this->assertSame('delivered', $order->fresh()->status);

        // 4. Home checks it in: stock goes from 3 to 63
        $owner()->get(route('facility.pharmacy.show', $order->id))->assertOk()->assertSee('Check it in')->assertSee('Sam Lee');
        $owner()->post(route('facility.pharmacy.receive', $order->id), ['quantity' => 60])->assertRedirect();
        $this->assertSame('completed', $order->fresh()->status);
        $this->assertSame(63, (int) $a['med']->fresh()->stock_on_hand);
        $owner()->get(route('facility.pharmacy.pdf', $order->id))->assertOk();
        $this->assertGreaterThanOrEqual(9, DB::table('pharmacy_order_events')->where('pharmacy_order_id', $order->id)->count());
        // Closed orders refuse pharmacy updates
        $this->post(route('pharmacy.portal.act', $order->fresh()->public_token), ['action' => 'filled', 'pharmacist' => 'X'])->assertForbidden();

        // Nobody from Home B can see or touch it
        $bOwner = fn () => $this->actingAs($b['admin'])->withSession(['facility_id' => $b['f']->id]);
        $bOwner()->get(route('facility.pharmacy.show', $order->id))->assertNotFound();
        $bOwner()->get(route('facility.pharmacy.index', ['tab' => 'all']))->assertOk()->assertDontSee("Amani Testresident A{$tag}");
        $this->actingAs($b['prov'])->get(route('provider.pharmacy.show', $order->id))->assertNotFound();
        $this->actingAs($b['prov'])->get(route('provider.pharmacy.index', ['tab' => 'all']))->assertOk()->assertDontSee("Amani Testresident A{$tag}");
        $this->actingAs($b['prov'])->post(route('provider.pharmacy.note', $order->id), ['note' => 'hi'])->assertNotFound();
        $bOwner()->post(route('facility.pharmacy.store'), ['client_id' => $a['c']->id, 'order_type' => 'refill', 'route_to' => 'pharmacy', 'medication_name' => 'X'])->assertNotFound();
        // Caregivers do not use the pharmacy center
        $this->actingAs($a['cgU'])->get(route('facility.pharmacy.index'))->assertForbidden();

        // The link expires
        $order->forceFill(['token_expires_at' => now()->subDay()])->save();
        $this->get(route('pharmacy.portal', $order->public_token))->assertStatus(410);
    }

    public function test_new_prescription_goes_onto_emar_and_controlled_rules(): void
    {
        $tag = uniqid();
        $a = $this->home("C{$tag}");
        $owner = fn () => $this->actingAs($a['admin'])->withSession(['facility_id' => $a['f']->id]);
        $prov = fn () => $this->actingAs($a['prov'])->withSession(['facility_id' => $a['f']->id]);

        $prov()->get(route('provider.pharmacy.create', ['client_id' => $a['c']->id]))->assertOk()->assertSee('Penicillin');
        // Must sign
        $prov()->post(route('provider.pharmacy.store'), ['client_id' => $a['c']->id, 'order_type' => 'new', 'medication_name' => 'Lisinopril'])->assertSessionHasErrors('sign');
        $prov()->post(route('provider.pharmacy.store'), ['client_id' => $a['c']->id, 'order_type' => 'new', 'medication_name' => 'Lisinopril', 'dosage' => '10 mg',
            'frequency' => 'Once daily', 'route' => 'By mouth', 'quantity' => 30, 'pharmacy_name' => 'Corner Pharmacy', 'pharmacy_fax' => '555', 'sign' => '1'])->assertRedirect();
        $order = PharmacyOrder::where('client_id', $a['c']->id)->where('medication_name', 'Lisinopril')->firstOrFail();
        $this->assertSame('pending', $order->status);
        $prov()->post(route('provider.pharmacy.send', $order->id), ['via' => 'email'])->assertSessionHasErrors('via'); // no email on file
        $prov()->post(route('provider.pharmacy.send', $order->id), ['via' => 'print'])->assertRedirect();
        $this->assertSame('sent', $order->fresh()->status);

        $owner()->post(route('facility.pharmacy.receive', $order->id), ['quantity' => 30, 'emar_times' => ['Morning']])->assertRedirect();
        $med = Medication::where('client_id', $a['c']->id)->where('medication_name', 'Lisinopril')->firstOrFail();
        $this->assertSame('active', $med->status);
        $this->assertSame('approved', $med->approval_status);
        $this->assertSame(30, (int) $med->stock_on_hand);
        $this->assertSame(['Morning'], $med->emar_times);

        // Controlled: never emailed
        $prov()->post(route('provider.pharmacy.store'), ['client_id' => $a['c']->id, 'order_type' => 'new', 'medication_name' => 'Oxycodone', 'dosage' => '5 mg',
            'is_controlled' => '1', 'is_prn' => '1', 'quantity' => 10, 'pharmacy_email' => 'rx@x.example', 'sign' => '1'])->assertRedirect();
        $ctrl = PharmacyOrder::where('medication_name', 'Oxycodone')->where('client_id', $a['c']->id)->firstOrFail();
        $prov()->post(route('provider.pharmacy.send', $ctrl->id), ['via' => 'email'])->assertSessionHasErrors('via');
        $prov()->post(route('provider.pharmacy.send', $ctrl->id), ['via' => 'erx'])->assertRedirect();

        // Stop a medicine: it leaves the eMAR at once
        $prov()->post(route('provider.pharmacy.store'), ['client_id' => $a['c']->id, 'order_type' => 'discontinue', 'medication_id' => $a['med']->id,
            'medication_name' => 'Metformin', 'request_note' => 'Kidney function', 'sign' => '1'])->assertRedirect();
        $this->assertSame('discontinued', $a['med']->fresh()->status);

        // A home without a KassCare provider cannot ask for a new medicine, but can ask the pharmacy for a refill
        DB::table('facility_provider')->where('facility_id', $a['f']->id)->delete();
        $owner()->post(route('facility.pharmacy.store'), ['client_id' => $a['c']->id, 'order_type' => 'new', 'route_to' => 'provider', 'medication_name' => 'Aspirin'])->assertSessionHasErrors('route_to');
        $owner()->post(route('facility.pharmacy.store'), ['client_id' => $a['c']->id, 'order_type' => 'refill', 'route_to' => 'pharmacy', 'medication_id' => $med->id,
            'medication_name' => 'Lisinopril', 'quantity' => 30, 'pharmacy_email' => 'rx@corner.example'])->assertRedirect();
        $direct = PharmacyOrder::where('client_id', $a['c']->id)->where('order_type', 'refill')->latest('id')->firstOrFail();
        $this->assertSame('sent', $direct->status);
        $this->assertSame('pharmacy', $direct->route_to);

        // CareWatch notices a stuck order
        DB::table('pharmacy_orders')->where('id', $direct->id)->update(['updated_at' => now()->subDays(3)]);
        $this->artisan('kasscare:care-watch')->assertSuccessful();
        $this->assertTrue(DB::table('alerts')->where('facility_id', $a['f']->id)->where('type', 'pharmacy_late')->exists());
    }
}
