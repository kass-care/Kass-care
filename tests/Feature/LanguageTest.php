<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Caregivers can use KassCare in their own language. */
class LanguageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['security.two_factor.enabled' => false]);
    }

    public function test_every_language_file_is_complete_and_valid(): void
    {
        $en = array_keys(json_decode(file_get_contents(lang_path('es.json')), true));
        foreach (array_keys(config('languages')) as $code) {
            if ($code === 'en') {
                continue;
            }
            $file = lang_path("{$code}.json");
            $this->assertFileExists($file);
            $data = json_decode(file_get_contents($file), true);
            $this->assertIsArray($data, "$code.json is not valid JSON");
            $this->assertSame([], array_values(array_diff($en, array_keys($data))), "$code.json is missing sentences");
            $this->assertSame([], array_keys(array_filter($data, fn ($v) => trim($v) === '')), "$code.json has empty sentences");
        }
    }

    public function test_caregiver_switches_language(): void
    {
        $tag = uniqid();
        $f = Facility::forceCreate(['name' => "Lang Home {$tag}", 'subscription_status' => 'active', 'plan' => 'facility']);
        $cg = User::forceCreate(['name' => 'Asha Caregiver', 'email' => "asha{$tag}@example.com", 'password' => Hash::make('secret-pass-123'),
            'role' => 'caregiver', 'facility_id' => $f->id]);

        $this->actingAs($cg)->get(route('caregiver.dashboard'))->assertOk()->assertSee('Care checklist')->assertSee('Language');

        foreach (['es' => 'Lista de cuidados', 'sw' => 'Orodha ya huduma', 'so' => 'Liiska daryeelka', 'ru' => 'Список ухода', 'vi' => 'Danh sách chăm sóc'] as $code => $phrase) {
            $this->post(route('language.update'), ['locale' => $code])->assertRedirect();
            $this->assertSame($code, $cg->fresh()->locale);
            $this->actingAs($cg->fresh())->get(route('caregiver.dashboard'))->assertOk()->assertSee($phrase);
            $this->get(route('caregiver.care-tasks.index'))->assertOk();
            $this->get(route('caregiver.emar.index'))->assertOk();
            $this->get(route('caregiver.visits'))->assertOk();
            $this->get(route('caregiver.incidents.create'))->assertOk();
            $this->get(route('caregiver.shifts.index'))->assertOk();
        }

        $this->post(route('language.update'), ['locale' => 'xx'])->assertSessionHasErrors('locale');
        $this->post(route('language.update'), ['locale' => 'en'])->assertRedirect();
        $this->assertNull($cg->fresh()->locale);
        $this->actingAs($cg->fresh())->get(route('caregiver.dashboard'))->assertSee('Care checklist');
    }
}
