<?php

namespace Tests\Feature;

use App\Models\Caregiver;
use App\Models\Client;
use App\Models\Facility;
use App\Models\LegalAcceptance;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Break-in test: the owner, caregiver, provider and family of Home B try to
 * open every page using Home A's record numbers. No page may show Home A's
 * resident, medicine or files.
 */
class CrossHomeSecurityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['security.two_factor.enabled' => false]);
    }

    private function home(string $tag, string $secretName, string $secretMed): array
    {
        $u = fn (array $a) => User::forceCreate(array_merge(['password' => Hash::make('secret-pass-123'), 'subscription_status' => 'active', 'email_verified_at' => now()], $a));
        $f = Facility::forceCreate(['name' => "Home {$tag}", 'subscription_status' => 'active', 'plan' => 'facility']);
        $admin = $u(['name' => "Owner {$tag}", 'email' => "owner{$tag}@example.com", 'role' => 'admin', 'facility_id' => $f->id, 'plan' => 'facility']);
        $prov = $u(['name' => "Provider {$tag}", 'email' => "prov{$tag}@example.com", 'role' => 'provider', 'plan' => 'provider_pro']);
        $cgU = $u(['name' => "Caregiver {$tag}", 'email' => "cg{$tag}@example.com", 'role' => 'caregiver', 'facility_id' => $f->id]);
        foreach ([$admin, $prov] as $o) {
            LegalAcceptance::record($o, 'baa', ['signer_title' => 'Owner', 'organization' => $f->name]);
        }
        DB::table('facility_provider')->insert(['facility_id' => $f->id, 'provider_id' => $prov->id, 'created_at' => now(), 'updated_at' => now()]);
        $cg = Caregiver::withoutGlobalScopes()->forceCreate(['user_id' => $cgU->id, 'facility_id' => $f->id, 'name' => $cgU->name, 'email' => $cgU->email, 'status' => 'Active']);
        $c = Client::withoutGlobalScopes()->forceCreate(['name' => $secretName, 'facility_id' => $f->id, 'provider_id' => $prov->id, 'caregiver_id' => $cg->id, 'date_of_birth' => '1940-01-01', 'mrn' => 'S' . $tag]);
        $fam = $u(['name' => "Family {$tag}", 'email' => "fam{$tag}@example.com", 'role' => 'family', 'facility_id' => $f->id, 'client_id' => $c->id]);
        $v = Visit::withoutGlobalScopes()->forceCreate(['client_id' => $c->id, 'facility_id' => $f->id, 'provider_id' => $prov->id, 'caregiver_id' => $cgU->id, 'visit_date' => now()->toDateString(), 'start_time' => now(), 'status' => 'scheduled']);
        $med = DB::table('medications')->insertGetId(['client_id' => $c->id, 'medication_name' => $secretMed, 'dose' => '1 mg', 'status' => 'active', 'prescribed_by' => $prov->id, 'emar_times' => json_encode(['Morning']), 'created_at' => now(), 'updated_at' => now()]);
        $ins = fn ($t, array $row) => DB::table($t)->insertGetId($row + ['created_at' => now(), 'updated_at' => now()]);
        $ids = [
            'client' => $c->id, 'patient' => $c->id, 'id' => $c->id, 'visit' => $v->id, 'visitId' => $v->id,
            'facility' => $f->id, 'caregiver' => $cgU->id, 'user' => $cgU->id, 'provider' => $prov->id, 'medication' => $med,
            'careLog' => $ins('care_logs', ['visit_id' => $v->id, 'notes' => "Note about {$secretName}", 'reviewed' => false]),
            'providerNote' => $n = $ins('provider_notes', ['client_id' => $c->id, 'visit_id' => $v->id, 'provider_id' => $prov->id, 'note' => "Seen {$secretName}", 'status' => 'signed', 'signed_at' => now()]),
            'note' => $n,
            'diagnosis' => $ins('diagnoses', ['client_id' => $c->id, 'user_id' => $prov->id, 'icd_code' => 'I10', 'diagnosis_name' => 'Hypertension ' . $secretName, 'status' => 'active']),
            'order' => $ins('pharmacy_orders', ['client_id' => $c->id, 'provider_id' => $prov->id, 'medication_name' => $secretMed, 'refills' => 0, 'status' => 'draft']),
            'claim' => $ins('claims', ['client_id' => $c->id, 'visit_id' => $v->id, 'provider_id' => $prov->id, 'facility_id' => $f->id, 'claim_number' => 'C' . $tag, 'status' => 'draft', 'is_test' => true, 'resubmission_count' => 0, 'billing_notes' => $secretName]),
            'admissionPacket' => $ins('admission_packets', ['facility_id' => $f->id, 'client_id' => $c->id, 'packet_name' => 'Packet', 'status' => 'draft', 'resident_name' => $secretName, 'public_token' => (string) \Illuminate\Support\Str::uuid()]),
            'patientDocument' => $ins('patient_documents', ['facility_id' => $f->id, 'patient_id' => $c->id, 'title' => "Doc {$secretName}", 'file_path' => 'patient_documents/none.pdf']),
            'document' => $ins('compliance_documents', ['facility_id' => $f->id, 'title' => "License {$secretName}", 'file_path' => 'facility-compliance/none.pdf']),
            'message' => $ins('provider_messages', ['facility_id' => $f->id, 'client_id' => $c->id, 'sender_id' => $admin->id, 'provider_id' => $prov->id, 'message' => "About {$secretName}", 'priority' => 'normal']),
            'plan' => \App\Models\CarePlan::forceCreate(['client_id' => $c->id, 'facility_id' => $f->id, 'version' => 1, 'status' => 'active', 'plan_type' => 'full', 'sections' => ['eating' => ['needs' => $secretName]]])->id,
            'invoice' => \App\Models\Invoice::create(['facility_id' => $f->id, 'client_id' => $c->id, 'number' => 'INV-1', 'bill_to_name' => 'Fam', 'issue_date' => now()->toDateString(), 'items' => [['description' => $secretName, 'qty' => 1, 'unit_cents' => 100]], 'total_cents' => 100, 'status' => 'sent'])->id,
            'facilityProviderCycle' => $ins('facility_provider_cycles', ['facility_id' => $f->id, 'provider_id' => $prov->id]),
        ];

        return compact('f', 'admin', 'prov', 'cgU', 'fam', 'c', 'ids');
    }

    public function test_home_b_cannot_see_home_a(): void
    {
        $tag = uniqid();
        $secretName = "Zawadi Secretresident {$tag}";
        $secretMed = "Secretozine{$tag}";
        $a = $this->home("A{$tag}", $secretName, $secretMed);
        $b = $this->home("B{$tag}", "Other Person {$tag}", "Othermed{$tag}");

        $skipUri = '#(^|/)(stripe|_ignition|sanctum|storage|up$|logout)|\{(token|hash|path|documentTemplate)\}#';
        $leaks = [];
        $tried = 0;
        foreach (['admin' => $b['admin'], 'caregiver' => $b['cgU'], 'provider' => $b['prov'], 'family' => $b['fam']] as $role => $user) {
            foreach (Route::getRoutes() as $route) {
                $uri = $route->uri();
                if (! in_array('GET', $route->methods(), true) || ! str_contains($uri, '{') || preg_match($skipUri, $uri)) {
                    continue;
                }
                $url = preg_replace_callback('/\{(\w+)\??\}/', fn ($m) => $a['ids'][$m[1]] ?? 'MISSING', $uri);
                if (str_contains($url, 'MISSING')) {
                    continue;
                }
                $tried++;
                try {
                    $res = $this->actingAs($user->fresh())->get('/' . ltrim($url, '/'));
                } catch (\Throwable $e) {
                    continue;
                }
                $type = (string) $res->headers->get('content-type');
                $body = $res->getStatusCode() === 200 && ! str_contains($type, 'pdf') && ! str_contains($type, 'zip') && ! str_contains($type, 'octet') ? $res->getContent() : '';
                if ($res->getStatusCode() === 200 && (str_contains($body, $secretName) || str_contains($body, $secretMed) || str_contains($type, 'pdf') || str_contains($type, 'zip'))) {
                    $leaks[] = "{$role}: GET /{$url}";
                }
            }
        }

        $this->assertGreaterThan(50, $tried);
        $this->assertSame([], $leaks, "Home B could see Home A's records:\n" . implode("\n", $leaks));
    }

    /** A fingerprint of everything that belongs to Home A. */
    private function fingerprint(array $a): string
    {
        $c = $a['c']->id;
        $parts = [];
        foreach (['clients' => ['id', $c], 'visits' => ['client_id', $c], 'medications' => ['client_id', $c], 'care_logs' => ['visit_id', $a['ids']['visit']],
            'provider_notes' => ['client_id', $c], 'diagnoses' => ['client_id', $c], 'pharmacy_orders' => ['client_id', $c], 'claims' => ['client_id', $c],
            'admission_packets' => ['client_id', $c], 'patient_documents' => ['patient_id', $c], 'compliance_documents' => ['facility_id', $a['f']->id],
            'provider_messages' => ['client_id', $c], 'care_plans' => ['client_id', $c], 'invoices' => ['client_id', $c], 'facilities' => ['id', $a['f']->id],
            'users' => ['facility_id', $a['f']->id], 'emar_administrations' => ['client_id', $c], 'incident_reports' => ['client_id', $c]] as $t => [$col, $val]) {
            $rows = DB::table($t)->where($col, $val)->orderBy('id')->get()->map(fn ($r) => collect((array) $r)->except(['updated_at', 'last_seen_at', 'last_activity_at', 'remember_token'])->all());
            $parts[] = $t . ':' . md5(json_encode($rows));
        }

        return implode('|', $parts);
    }

    public function test_home_b_cannot_change_home_a(): void
    {
        $tag = uniqid();
        $a = $this->home("A{$tag}", "Zawadi Secretresident {$tag}", "Secretozine{$tag}");
        $b = $this->home("B{$tag}", "Other Person {$tag}", "Othermed{$tag}");
        $payload = ['status' => 'cancelled', 'notes' => 'HACK', 'note' => 'HACK', 'name' => 'HACK', 'title' => 'HACK', 'description' => 'HACK',
            'medication_name' => 'HACK', 'dose' => '9 mg', 'message' => 'HACK', 'reply' => 'HACK', 'provider_reply' => 'HACK', 'method' => 'cash',
            'prn_effect' => 'effective', 'client_id' => $a['c']->id, 'patient_id' => $a['c']->id, 'facility_id' => $a['f']->id, 'visit_id' => $a['ids']['visit'],
            'email' => 'hack' . $tag . '@example.com', 'scheduled_time' => 'Morning', 'units_per_dose' => 1, 'refill_days' => 7, 'stock_on_hand' => 1,
            'counted' => 1, 'witness_name' => 'X', 'type' => 'received', 'quantity' => 1, 'diagnosis_name' => 'HACK', 'icd_code' => 'Z00', 'confirm' => 1];
        $skipUri = '#(^|/)(stripe|_ignition|sanctum|storage|logout|language|two-factor)|\{(token|hash|path|documentTemplate)\}#';
        $changed = [];
        $tried = 0;
        $before = $this->fingerprint($a);

        foreach (['admin' => $b['admin'], 'caregiver' => $b['cgU'], 'provider' => $b['prov'], 'family' => $b['fam']] as $role => $user) {
            foreach (Route::getRoutes() as $route) {
                $uri = $route->uri();
                $method = collect($route->methods())->first(fn ($m) => in_array($m, ['POST', 'PUT', 'PATCH', 'DELETE'], true));
                if (! $method || ! str_contains($uri, '{') || preg_match($skipUri, $uri)) {
                    continue;
                }
                $url = preg_replace_callback('/\{(\w+)\??\}/', fn ($m) => $a['ids'][$m[1]] ?? 'MISSING', $uri);
                if (str_contains($url, 'MISSING')) {
                    continue;
                }
                $tried++;
                try {
                    $this->actingAs($user->fresh())->call($method, '/' . ltrim($url, '/'), $payload);
                } catch (\Throwable $e) {
                }
                $now = $this->fingerprint($a);
                if ($now !== $before) {
                    $diff = array_diff(explode('|', $now), explode('|', $before));
                    $changed[] = "{$role}: {$method} /{$url} changed " . implode(', ', array_map(fn ($d) => explode(':', $d)[0], $diff));
                    $before = $now;
                }
            }
        }

        $this->assertGreaterThan(30, $tried);
        $this->assertSame([], $changed, "Home B changed Home A's records:\n" . implode("\n", $changed));
    }
}
