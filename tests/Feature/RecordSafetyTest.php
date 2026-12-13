<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Facility;
use App\Models\LegalAcceptance;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/** Records are never wiped by accident; discharged residents leave daily screens; uploads are private. */
class RecordSafetyTest extends TestCase
{
    private function world(): array
    {
        $tag = uniqid();
        $f = Facility::forceCreate(['name' => "Safe Home {$tag}", 'subscription_status' => 'active', 'plan' => 'facility']);
        $u = fn ($role, array $x = []) => User::forceCreate($x + ['name' => ucfirst($role) . " {$tag}", 'email' => "{$role}{$tag}@example.com", 'password' => Hash::make('secret-pass-123'), 'role' => $role, 'facility_id' => $f->id, 'plan' => 'facility', 'subscription_status' => 'active']);
        $owner = $u('admin');
        LegalAcceptance::record($owner, 'baa', ['signer_title' => 'Owner', 'organization' => $f->name]);
        $cg = $u('caregiver');
        $prov = $u('provider', ['facility_id' => null, 'plan' => 'provider_pro']);
        LegalAcceptance::record($prov, 'baa', ['signer_title' => 'Provider', 'organization' => 'Clinic']);
        $super = $u('super_admin', ['facility_id' => null]);
        $c = Client::withoutGlobalScopes()->forceCreate(['name' => "Resident {$tag}", 'facility_id' => $f->id]);
        $med = DB::table('medications')->insertGetId(['client_id' => $c->id, 'medication_name' => 'Keepmed', 'status' => 'active', 'prescribed_by' => $prov->id, 'emar_times' => json_encode(['Morning']), 'created_at' => now(), 'updated_at' => now()]);

        return compact('f', 'owner', 'cg', 'prov', 'super', 'c', 'med', 'tag');
    }

    public function test_closing_an_account_keeps_records(): void
    {
        $w = $this->world();
        config(['security.two_factor.enabled' => false]);

        // A provider cannot close their own account (would orphan prescriptions).
        $this->actingAs($w['prov'])->delete(route('profile.destroy'), ['password' => 'secret-pass-123'])->assertSessionHasErrors(['password'], null, 'userDeletion');
        $this->assertNotNull(User::find($w['prov']->id));
        $this->assertTrue(DB::table('medications')->where('id', $w['med'])->exists());

        // A caregiver's account is closed, not deleted; they cannot sign in again.
        $this->actingAs($w['cg'])->delete(route('profile.destroy'), ['password' => 'secret-pass-123'])->assertRedirect('/');
        $this->assertNotNull(User::find($w['cg']->id)?->deactivated_at);
        auth()->logout();
        $this->post('/login', ['email' => $w['cg']->email, 'password' => 'secret-pass-123']);
        $this->assertGuest();

        // Super admin "delete" of a provider with prescriptions deactivates instead.
        $this->actingAs($w['super'])->delete(route('admin.providers.destroy', $w['prov']->id))->assertRedirect();
        $this->assertNotNull(User::find($w['prov']->id)?->deactivated_at);
        $this->assertTrue(DB::table('medications')->where('id', $w['med'])->exists());

        // Super admin cannot delete a resident who has records.
        $this->actingAs($w['super'])->withSession(['facility_id' => $w['f']->id])->delete(route('admin.clients.destroy', $w['c']->id))->assertSessionHas('error');
        $this->assertNotNull(Client::withoutGlobalScopes()->find($w['c']->id));
        $this->delete(route('admin.facilities.destroy', $w['f']->id))->assertSessionHas('error');
        $this->assertNotNull(Facility::find($w['f']->id));
    }

    public function test_discharge_removes_resident_from_daily_screens_but_keeps_records(): void
    {
        $w = $this->world();
        config(['security.two_factor.enabled' => false]);
        $future = Visit::withoutGlobalScopes()->forceCreate(['client_id' => $w['c']->id, 'facility_id' => $w['f']->id, 'caregiver_id' => $w['cg']->id,
            'visit_date' => now()->addDays(3)->toDateString(), 'status' => 'scheduled']);

        $this->actingAs($w['cg'])->get(route('caregiver.emar.index'))->assertSee($w['c']->name);
        $this->actingAs($w['owner'])->post(route('facility.patients.discharge', $w['c']->id), ['status' => 'discharged', 'discharged_at' => now()->addDay()->toDateString()])
            ->assertSessionHasErrors('discharged_at'); // no future dates
        $this->post(route('facility.patients.discharge', $w['c']->id), ['status' => 'discharged', 'discharged_at' => now()->toDateString(), 'discharge_reason' => 'Moved to daughter'])
            ->assertRedirect()->assertSessionHas('success');
        $c = $w['c']->fresh();
        $this->assertSame('discharged', $c->status);
        $this->assertSame('cancelled', $future->fresh()->status);
        $this->get(route('facility.patients.show', $c->id))->assertOk()->assertSee('Readmit')->assertSee('Moved to daughter');

        $this->actingAs($w['cg']->fresh())->get(route('caregiver.emar.index'))->assertDontSee($w['c']->name);
        $this->get(route('caregiver.care-tasks.index'))->assertDontSee($w['c']->name);
        $this->assertTrue(DB::table('medications')->where('id', $w['med'])->exists());
        $this->actingAs($w['owner'])->get(route('facility.inspection.resident', $c->id))->assertOk(); // still in the binder

        $this->post(route('facility.patients.readmit', $c->id))->assertSessionHas('success');
        $this->assertNull($c->fresh()->status);
    }

    public function test_uploads_are_private(): void
    {
        $w = $this->world();
        config(['security.two_factor.enabled' => false]);
        Storage::fake('local');
        Storage::fake('public');

        $this->actingAs($w['owner'])->withSession(['facility_id' => $w['f']->id])
            ->post(route('facility.patient-documents.store'), ['patient_id' => $w['c']->id, 'title' => 'POLST', 'document' => UploadedFile::fake()->create('polst.pdf', 20, 'application/pdf')])
            ->assertSessionHas('success');
        $doc = DB::table('patient_documents')->where('patient_id', $w['c']->id)->first();
        Storage::disk('local')->assertExists($doc->file_path);
        Storage::disk('public')->assertMissing($doc->file_path);
        $this->get(route('facility.patient-documents.download', $doc->id))->assertOk();
        $this->post(route('facility.patient-documents.store'), ['patient_id' => $w['c']->id, 'title' => 'Bad', 'document' => UploadedFile::fake()->create('x.html', 1, 'text/html')])
            ->assertSessionHasErrors('document');

        // Another home's owner cannot download it.
        $other = $this->world();
        $this->actingAs($other['owner'])->withSession(['facility_id' => $other['f']->id])->get(route('facility.patient-documents.download', $doc->id))->assertForbidden();

        // Moving old public files into the private folder.
        Storage::disk('public')->put('patient_documents/old.pdf', 'PDF');
        $this->artisan('kasscare:secure-files', ['--go' => true])->assertSuccessful();
        Storage::disk('public')->assertMissing('patient_documents/old.pdf');
        Storage::disk('local')->assertExists('patient_documents/old.pdf');
    }
}
