<?php

namespace Tests\Feature;

use App\Models\Caregiver;
use App\Models\Client;
use App\Models\Facility;
use App\Models\LegalAcceptance;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Owner admits a resident with the wizard; caregivers in that home (and only that home) see the Kardex. */
class AdmissionKardexTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['security.two_factor.enabled' => false]);
        Storage::fake('local');
    }

    private function home(string $tag): array
    {
        $u = fn (array $a) => User::forceCreate(array_merge(['password' => Hash::make('secret-pass-123'), 'subscription_status' => 'active', 'email_verified_at' => now()], $a));
        $f = Facility::forceCreate(['name' => "Home {$tag}", 'subscription_status' => 'active', 'plan' => 'facility']);
        $admin = $u(['name' => "Owner {$tag}", 'email' => "owner{$tag}@example.com", 'role' => 'admin', 'facility_id' => $f->id, 'plan' => 'facility']);
        LegalAcceptance::record($admin, 'baa', ['signer_title' => 'Owner', 'organization' => $f->name]);
        $cgU = $u(['name' => "Caregiver {$tag}", 'email' => "cg{$tag}@example.com", 'role' => 'caregiver', 'facility_id' => $f->id]);
        Caregiver::withoutGlobalScopes()->forceCreate(['user_id' => $cgU->id, 'facility_id' => $f->id, 'name' => $cgU->name, 'email' => $cgU->email, 'status' => 'Active']);

        return compact('f', 'admin', 'cgU');
    }

    public function test_full_admission_builds_the_kardex(): void
    {
        $tag = uniqid();
        $a = $this->home("A{$tag}");
        $b = $this->home("B{$tag}");
        $owner = fn () => $this->actingAs($a['admin'])->withSession(['facility_id' => $a['f']->id]);

        $owner()->get(route('facility.admissions.index'))->assertOk()->assertSee('Admit a new resident');
        $owner()->get(route('facility.admissions.create'))->assertOk();

        // Step 1
        $owner()->post(route('facility.admissions.store'), [
            'name' => "Wanjiru Testresident {$tag}", 'preferred_name' => 'Shiru', 'date_of_birth' => '1942-03-04',
            'room' => '7', 'admitted_at' => now()->toDateString(), 'admitted_from' => 'hospital', 'language' => 'Swahili',
            'diagnosis' => 'Type 2 diabetes', 'pharmacy' => 'Test Pharmacy',
        ])->assertRedirect();
        $client = Client::withoutGlobalScopes()->where('name', "Wanjiru Testresident {$tag}")->firstOrFail();
        $this->assertSame($a['f']->id, (int) $client->facility_id);

        for ($n = 1; $n <= 6; $n++) {
            $owner()->get(route('facility.admissions.step', [$client->id, $n]))->assertOk();
        }

        // Step 2
        $owner()->post(route('facility.admissions.save', [$client->id, 2]), [
            'code_status' => 'dnr', 'polst_on_file' => '1', 'legal_type' => 'poa_health', 'legal_name' => 'Peter Kariuki', 'legal_phone' => '(360) 555-0199',
            'contacts' => [['name' => 'Peter Kariuki', 'relationship' => 'Son', 'phone' => '(360) 555-0199'], ['name' => '']],
        ])->assertRedirect(route('facility.admissions.step', [$client->id, 3]));
        // Step 3
        $owner()->post(route('facility.admissions.save', [$client->id, 3]), [
            'diet' => 'diabetic', 'texture' => 'pureed', 'liquids' => 'honey', 'mobility' => 'walker', 'transfer' => 'two',
            'fall_risk' => 'high', 'cognition' => 'moderate', 'continence' => 'occasional', 'elopement_risk' => '1',
            'special_instructions' => 'Check sugar before meals',
        ])->assertRedirect();
        // A bad option is refused
        $owner()->post(route('facility.admissions.save', [$client->id, 3]), ['diet' => 'pizza'])->assertSessionHasErrors('diet');
        // Step 4
        $owner()->post(route('facility.admissions.save', [$client->id, 4]), ['allergies' => 'Penicillin', 'reconciled' => '1'])->assertRedirect();
        // Step 5 upload
        $owner()->post(route('facility.admissions.save', [$client->id, 5]), [
            'category' => 'TB test', 'document' => UploadedFile::fake()->create('tb.pdf', 20, 'application/pdf'),
        ])->assertRedirect();
        $this->assertDatabaseHas('patient_documents', ['patient_id' => $client->id, 'category' => 'TB test']);
        // Step 6 finish
        $owner()->post(route('facility.admissions.save', [$client->id, 6]))->assertRedirect(route('facility.kardex.show', $client->id));

        $p = DB::table('resident_profiles')->where('client_id', $client->id)->first();
        $this->assertSame('dnr', $p->code_status);
        $this->assertNotNull($p->meds_reconciled_at);
        $this->assertNotNull($p->admission_completed_at);

        $owner()->get(route('facility.kardex.show', $client->id))->assertOk()->assertSee('DNR (no CPR)')->assertSee('Penicillin')->assertSee('Pureed');
        $pdf = $owner()->get(route('facility.kardex.pdf', $client->id));
        $pdf->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        $owner()->get(route('facility.kardex.print-all'))->assertOk();
        $owner()->get(route('facility.inspection.resident', $client->id))->assertOk();

        // Caregiver in this home sees it (in Swahili too)
        $this->actingAs($a['cgU'])->get(route('caregiver.kardex.index'))->assertOk()->assertSee("Wanjiru Testresident {$tag}");
        $this->actingAs($a['cgU'])->get(route('caregiver.kardex.show', $client->id))->assertOk()
            ->assertSee('DNR (no CPR)')->assertSee('Penicillin')->assertSee('Check sugar before meals')->assertSee('Peter Kariuki');
        $a['cgU']->forceFill(['locale' => 'sw'])->save();
        $this->actingAs($a['cgU']->fresh())->get(route('caregiver.kardex.show', $client->id))->assertOk()->assertSee('HALI YA UFUFUAJI')->assertSee('MZIO');

        // The other home sees nothing
        $this->actingAs($b['cgU'])->get(route('caregiver.kardex.show', $client->id))->assertNotFound();
        $this->actingAs($b['cgU'])->get(route('caregiver.kardex.index'))->assertOk()->assertDontSee("Wanjiru Testresident {$tag}");
        $this->actingAs($b['admin'])->withSession(['facility_id' => $b['f']->id])->get(route('facility.kardex.show', $client->id))->assertNotFound();
        $this->actingAs($b['admin'])->withSession(['facility_id' => $b['f']->id])->get(route('facility.admissions.step', [$client->id, 2]))->assertNotFound();
        $this->actingAs($b['admin'])->withSession(['facility_id' => $b['f']->id])->post(route('facility.admissions.save', [$client->id, 2]), ['code_status' => 'full_code'])->assertNotFound();
        $this->assertSame('dnr', DB::table('resident_profiles')->where('client_id', $client->id)->value('code_status'));
        // Caregivers cannot use the owner pages
        $this->actingAs($a['cgU'])->get(route('facility.admissions.index'))->assertStatus(403);
    }
}
