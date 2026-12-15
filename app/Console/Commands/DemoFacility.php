<?php

namespace App\Console\Commands;

use App\Models\Caregiver;
use App\Models\CarePlan;
use App\Models\Client;
use App\Models\Facility;
use App\Models\LegalAcceptance;
use App\Models\Medication;
use App\Models\ProviderNote;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Builds a pretend adult family home for sales demos: residents, caregivers,
 * today's visits, medications, care plans, an incident, a family member and
 * a linked provider. Every person in it is made up. Demo accounts can only
 * see the demo home. Run again with --reset to start fresh.
 */
class DemoFacility extends Command
{
    protected $signature = 'kasscare:demo
        {email : Your own email. Demo logins use it with +demo-owner etc., so sign-in codes reach you}
        {--reset : Remove the existing demo home first}';

    protected $description = 'Create a pretend facility with sample residents and staff for demos';

    public const NAME = 'Evergreen Demo Home (sample data)';

    public function handle(): int
    {
        $email = strtolower(trim($this->argument('email')));
        if (! str_contains($email, '@')) {
            $this->error('Please give a real email, e.g. kasscare:demo you@gmail.com');

            return self::FAILURE;
        }
        [$local, $domain] = explode('@', $email, 2);
        $login = fn (string $who) => "{$local}+demo-{$who}@{$domain}";

        $existing = Facility::where('name', self::NAME)->first();
        if ($existing && ! $this->option('reset')) {
            $this->warn('The demo home already exists. Use --reset to rebuild it.');

            return self::SUCCESS;
        }
        if ($existing) {
            $this->wipe($existing, array_map($login, ['owner', 'caregiver', 'caregiver2', 'family', 'provider']));
        }

        $password = Str::password(14, symbols: false);
        $hash = Hash::make($password);

        DB::transaction(function () use ($login, $hash) {
            $facility = Facility::forceCreate([
                'name' => self::NAME, 'address' => '1806 NE 104th Street, Vancouver, WA 98686', 'phone' => '(206) 602-8000',
                'contact_person' => 'Demo Owner', 'subscription_status' => 'active', 'plan' => 'facility', 'facility_limit' => 1,
                'accepted_terms' => true, 'accepted_terms_at' => now(), 'visit_frequency_days' => 60,
                'latitude' => 45.6995, 'longitude' => -122.6587, 'allowed_radius_meters' => 152, 'place_of_service' => '14',
            ]);
            // Use the home's organization, else the first one, else create one.
            $org = $facility->organization_id
                ?: DB::table('organizations')->orderBy('id')->value('id')
                ?: DB::table('organizations')->insertGetId(['name' => 'KassCare', 'created_at' => now(), 'updated_at' => now()]);
            $user = fn (array $a) => User::forceCreate($a + ['password' => $hash, 'email_verified_at' => now(), 'password_set_at' => now(), 'subscription_status' => 'active', 'organization_id' => $org]);

            $owner = $user(['name' => 'Demo Owner', 'email' => $login('owner'), 'role' => 'admin', 'facility_id' => $facility->id, 'plan' => 'facility']);
            $cg1 = $user(['name' => 'Amina Otieno', 'email' => $login('caregiver'), 'role' => 'caregiver', 'facility_id' => $facility->id]);
            $cg2 = $user(['name' => 'Luis Ramirez', 'email' => $login('caregiver2'), 'role' => 'caregiver', 'facility_id' => $facility->id]);
            $prov = $user(['name' => 'Dr. Sarah Mwangi, NP', 'email' => $login('provider'), 'role' => 'provider', 'plan' => 'provider_pro',
                'npi' => '1234567893', 'billing_name' => 'Sarah Mwangi', 'billing_address' => '1 Demo Way', 'billing_city' => 'Vancouver',
                'billing_state' => 'WA', 'billing_zip' => '98686', 'fee_schedule' => ['99349' => 150, '99350' => 210]]);
            foreach ([$owner, $prov] as $u) {
                LegalAcceptance::record($u, 'baa', ['signer_name' => $u->name . ' (demo account)', 'signer_title' => 'Demo', 'organization' => self::NAME]);
            }
            DB::table('facility_provider')->insert(['facility_id' => $facility->id, 'provider_id' => $prov->id, 'created_at' => now(), 'updated_at' => now()]);
            foreach ([[$cg1, 'Lead caregiver'], [$cg2, 'Night caregiver']] as [$u, $pos]) {
                Caregiver::withoutGlobalScopes()->forceCreate(['user_id' => $u->id, 'facility_id' => $facility->id, 'organization_id' => $org, 'name' => $u->name, 'email' => $u->email, 'position' => $pos, 'status' => 'Active']);
            }

            $people = [
                ['Margaret "Peggy" Olsen', '1938-05-14', 'female', '1', 'Sulfa drugs', ['I10' => 'Hypertension', 'F03.90' => 'Dementia']],
                ['Joseph Kamau', '1944-11-02', 'male', '2', null, ['E11.9' => 'Type 2 diabetes']],
                ['Dorothy Nguyen', '1941-02-27', 'female', '3', 'Penicillin', ['I50.9' => 'Heart failure']],
                ['Harold Becker', '1936-08-09', 'male', '4', null, ['G20' => "Parkinson's disease"]],
                ['Ruth Johnson', '1947-12-19', 'female', '5', 'Latex', ['J44.9' => 'COPD']],
            ];
            $clients = [];
            foreach ($people as [$name, $dob, $sex, $room, $allergy, $dx]) {
                $clients[] = Client::withoutGlobalScopes()->forceCreate([
                    'name' => $name, 'date_of_birth' => $dob, 'gender' => $sex, 'room' => $room, 'allergies' => $allergy,
                    'facility_id' => $facility->id, 'provider_id' => $prov->id, 'organization_id' => $org,
                    'diagnosis' => implode(', ', $dx), 'pharmacy' => 'Demo Pharmacy, Vancouver',
                ]);
            }

            // Admission details that build each resident's Kardex
            if (\Illuminate\Support\Facades\Schema::hasTable('resident_profiles')) {
                $profiles = [
                    ['Peggy', 'dnr', 'regular', 'soft', 'thin', 'walker', 'standby', 'high', 'moderate', 'occasional', 'Glasses, hearing aid (left)', true, 'Gets anxious after 4 PM. Calms with old hymns and a walk in the garden.', 'Check the hearing aid is in before talking. Walk beside her to the bathroom at night.', 'Linda Olsen', 'Daughter'],
                    ['Joe', 'full_code', 'diabetic', 'regular', 'thin', 'independent', 'independent', 'low', 'alert', 'continent', 'Reading glasses', false, null, 'Check blood sugar before breakfast and supper. Loves chai with no sugar.', 'Grace Kamau', 'Wife'],
                    ['Dot', 'dnr_comfort', 'low_sodium', 'regular', 'thin', 'wheelchair', 'one', 'moderate', 'mild', 'continent', 'Dentures (upper)', false, null, 'Weigh every morning before breakfast. Call the nurse if weight goes up 3 lb in a day.', 'Tom Nguyen', 'Son'],
                    ['Harry', 'full_code', 'regular', 'minced', 'nectar', 'walker', 'one', 'high', 'mild', 'occasional', 'Glasses', false, 'May freeze when walking; count "1, 2, 3" with him.', 'Sit fully upright for meals. Give Parkinson medicine on time — a late dose makes walking hard.', 'Anne Becker', 'Niece'],
                    ['Ruth', 'full_code', 'regular', 'regular', 'thin', 'cane', 'independent', 'moderate', 'alert', 'continent', null, false, null, 'Oxygen 2 L by nose at night. No smoking or open flames near the oxygen.', 'Mark Johnson', 'Son'],
                ];
                foreach ($clients as $i => $c) {
                    [$pref, $code, $diet, $tex, $liq, $mob, $trf, $fall, $cog, $cont, $aids, $elope, $beh, $si, $cName, $cRel] = $profiles[$i];
                    DB::table('resident_profiles')->insert([
                        'client_id' => $c->id, 'facility_id' => $facility->id, 'admitted_at' => now()->subMonths(3 + $i)->toDateString(),
                        'admitted_from' => $i % 2 ? 'home' : 'hospital', 'preferred_name' => $pref, 'language' => 'English',
                        'code_status' => $code, 'polst_on_file' => $code !== 'full_code', 'legal_type' => 'poa_health',
                        'legal_name' => $cName, 'legal_phone' => '(360) 555-01' . (10 + $i),
                        'contacts' => json_encode([['name' => $cName, 'relationship' => $cRel, 'phone' => '(360) 555-01' . (10 + $i), 'email' => null]]),
                        'diet' => $diet, 'texture' => $tex, 'liquids' => $liq, 'mobility' => $mob, 'transfer' => $trf,
                        'fall_risk' => $fall, 'cognition' => $cog, 'continence' => $cont, 'aids' => $aids, 'elopement_risk' => $elope,
                        'behaviors' => $beh, 'special_instructions' => $si,
                        'meds_reconciled_at' => now()->subMonths(3 + $i), 'admission_completed_at' => now()->subMonths(3 + $i),
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }

            // Medications on the eMAR
            $meds = [
                [0, 'Lisinopril', '10 mg', 'Once daily', ['Morning']], [0, 'Donepezil', '5 mg', 'At bedtime', ['Bedtime']],
                [1, 'Metformin', '500 mg', 'Twice daily with meals', ['Morning', 'Evening']], [2, 'Furosemide', '20 mg', 'Once daily', ['Morning']],
                [3, 'Carbidopa-Levodopa', '25-100 mg', 'Three times daily', ['Morning', 'Noon', 'Evening']], [4, 'Tiotropium inhaler', '1 puff', 'Once daily', ['Morning']],
            ];
            $medRows = [];
            foreach ($meds as [$i, $n, $dose, $freq, $times]) {
                $medRows[] = Medication::forceCreate(['client_id' => $clients[$i]->id, 'medication_name' => $n, 'dose' => $dose, 'frequency' => $freq,
                    'route' => 'By mouth', 'emar_times' => $times, 'status' => 'active', 'approval_status' => 'approved', 'approved_by' => $prov->id,
                    'approved_at' => now()->subDays(20), 'prescribed_by' => $prov->id, 'start_date' => now()->subMonths(2)->toDateString()]);
            }
            foreach (array_slice($medRows, 0, 3) as $m) {
                DB::table('emar_administrations')->insert(['facility_id' => $facility->id, 'client_id' => $m->client_id, 'medication_id' => $m->id,
                    'caregiver_id' => $cg1->id, 'scheduled_date' => now()->toDateString(), 'scheduled_time' => 'Morning', 'status' => 'given',
                    'administered_at' => now()->setTime(8, 10), 'created_at' => now(), 'updated_at' => now()]);
            }

            // Advanced eMAR samples: stock on hand, one refill due, an as-needed controlled painkiller with a count log
            if (\Illuminate\Support\Facades\Schema::hasTable('medication_stock_events')) {
                $medRows[0]->forceFill(['stock_on_hand' => 24])->save();   // Lisinopril: 24 days
                $medRows[2]->forceFill(['stock_on_hand' => 9])->save();    // Metformin: 4 days -> refill due
                $oxy = Medication::forceCreate(['client_id' => $clients[3]->id, 'medication_name' => 'Oxycodone', 'dose' => '5 mg', 'frequency' => 'Every 6 hours as needed for pain',
                    'route' => 'By mouth', 'emar_times' => ['PRN'], 'is_prn' => true, 'is_controlled' => true, 'stock_on_hand' => 28, 'status' => 'active',
                    'approval_status' => 'approved', 'approved_by' => $prov->id, 'approved_at' => now()->subDays(20), 'prescribed_by' => $prov->id,
                    'start_date' => now()->subMonths(1)->toDateString()]);
                $log = fn ($type, $change, $bal, $at, array $x = []) => DB::table('medication_stock_events')->insert($x + ['facility_id' => $facility->id, 'client_id' => $oxy->client_id,
                    'medication_id' => $oxy->id, 'type' => $type, 'change' => $change, 'balance_after' => $bal, 'user_id' => $cg1->id, 'created_at' => $at, 'updated_at' => $at]);
                $log('received', 30, 30, now()->subDays(3), ['note' => 'Demo Pharmacy, Rx 55012', 'user_id' => $owner->id]);
                $log('count', 0, 30, now()->subDays(2), ['expected' => 30, 'counted' => 30, 'witness_name' => 'Luis Ramirez']);
                $given = DB::table('emar_administrations')->insertGetId(['facility_id' => $facility->id, 'client_id' => $oxy->client_id, 'medication_id' => $oxy->id,
                    'caregiver_id' => $cg1->id, 'scheduled_date' => now()->subDay()->toDateString(), 'scheduled_time' => 'PRN', 'status' => 'given',
                    'administered_at' => now()->subDay()->setTime(14, 5), 'prn_reason' => 'Back pain 6/10 after walking', 'prn_followup_due_at' => now()->subDay()->setTime(15, 5),
                    'prn_effect' => 'effective', 'prn_effect_note' => 'Pain 2/10, resting', 'prn_effect_at' => now()->subDay()->setTime(15, 10), 'prn_effect_by' => $cg1->id,
                    'created_at' => now()->subDay(), 'updated_at' => now()->subDay()]);
                $log('given', -1, 29, now()->subDay()->setTime(14, 5), ['emar_administration_id' => $given]);
                DB::table('emar_administrations')->insert(['facility_id' => $facility->id, 'client_id' => $oxy->client_id, 'medication_id' => $oxy->id,
                    'caregiver_id' => $cg1->id, 'scheduled_date' => now()->toDateString(), 'scheduled_time' => 'PRN', 'status' => 'given',
                    'administered_at' => now()->subMinutes(30), 'prn_reason' => 'Back pain 5/10', 'prn_followup_due_at' => now()->addMinutes(30),
                    'created_at' => now(), 'updated_at' => now()]);
                $log('given', -1, 28, now()->subMinutes(30));
            }

            // Pharmacy center: the usual pharmacy and orders at every stage
            if (\Illuminate\Support\Facades\Schema::hasTable('pharmacy_order_events')) {
                $pharm = new \App\Models\Pharmacy(['name' => 'Demo Pharmacy, Vancouver', 'phone' => '(360) 555-0150', 'fax' => '(360) 555-0151',
                    'email' => 'demo-pharmacy@example.com', 'address' => '100 Main St', 'city' => 'Vancouver', 'state' => 'WA', 'zip' => '98686', 'is_default' => true]);
                $pharm->facility_id = $facility->id;
                $pharm->save();
                $medFor = fn ($i, $name) => Medication::where('client_id', $clients[$i]->id)->where('medication_name', $name)->first();
                $rx = function ($i, $medName, array $o, array $events) use ($clients, $facility, $prov, $owner, $pharm, $medFor) {
                    $m = $medFor($i, $medName);
                    $order = \App\Models\PharmacyOrder::forceCreate($o + [
                        'client_id' => $clients[$i]->id, 'facility_id' => $facility->id, 'provider_id' => $prov->id, 'medication_id' => $m?->id,
                        'medication_name' => $medName, 'dosage' => $m?->dose, 'frequency' => $m?->frequency, 'route' => 'By mouth', 'quantity' => 30, 'days_supply' => 30,
                        'refills' => 0, 'allergies' => $clients[$i]->allergies ?: 'No known allergies recorded', 'pharmacy_id' => $pharm->id,
                        'pharmacy_name' => $pharm->name, 'pharmacy_email' => $pharm->email, 'pharmacy_phone' => $pharm->phone, 'pharmacy_fax' => $pharm->fax,
                        'prescribed_at' => now()->subDays(3), 'created_at' => now()->subDays(3),
                    ]);
                    foreach ($events as [$ago, $actor, $event, $note]) {
                        \App\Models\PharmacyOrderEvent::forceCreate(['pharmacy_order_id' => $order->id, 'facility_id' => $facility->id, 'actor' => $actor,
                            'user_id' => $actor === 'home' ? $owner->id : ($actor === 'provider' ? $prov->id : null),
                            'actor_name' => ['home' => $owner->name, 'provider' => $prov->name, 'pharmacy' => 'Sam Lee, PharmD (' . $pharm->name . ')', 'system' => 'KassCare'][$actor],
                            'event' => $event, 'note' => $note, 'created_at' => now()->subHours($ago), 'updated_at' => now()->subHours($ago)]);
                    }
                    if (in_array($o['status'], ['sent', 'received', 'problem', 'filled', 'delivered'], true)) {
                        $order->forceFill(['public_token' => \Illuminate\Support\Str::random(48), 'token_expires_at' => now()->addDays(21)])->save();
                    }
                    $order->forceFill(['updated_at' => now()->subHours($events ? end($events)[0] : 1)])->save();

                    return $order;
                };
                $rx(1, 'Metformin', ['status' => 'requested', 'order_type' => 'refill', 'route_to' => 'provider', 'requested_by' => $owner->id,
                    'request_note' => '6 tablets left; the pharmacy says no refills remain.'],
                    [[2, 'home', 'requested', '6 tablets left; the pharmacy says no refills remain.']]);
                $rx(2, 'Furosemide', ['status' => 'received', 'order_type' => 'refill', 'route_to' => 'provider', 'requested_by' => $owner->id, 'signed_at' => now()->subDays(1),
                    'signed_name' => $prov->name, 'sent_at' => now()->subHours(20), 'sent_via' => 'email', 'pharmacy_seen_at' => now()->subHours(18), 'refills' => 2],
                    [[30, 'home', 'requested', 'Weekly blister pack running low.'], [24, 'provider', 'approved', null], [20, 'provider', 'sent', 'Secure link emailed to the pharmacy'],
                     [18, 'pharmacy', 'seen', null], [17, 'pharmacy', 'received', 'Will be in tomorrow\'s delivery run.']]);
                $rx(0, 'Donepezil', ['status' => 'problem', 'problem' => 'prior_auth', 'order_type' => 'change', 'dosage' => '10 mg', 'signed_at' => now()->subDays(2),
                    'signed_name' => $prov->name, 'sent_at' => now()->subDays(2), 'sent_via' => 'email', 'pharmacy_seen_at' => now()->subDays(2), 'indication' => 'Dementia',
                    'instructions' => 'Take 1 tablet by mouth at bedtime. Dose increased from 5 mg.'],
                    [[50, 'provider', 'created', 'Increase to 10 mg after 6 weeks on 5 mg.'], [50, 'provider', 'signed', null], [49, 'provider', 'sent', 'Secure link emailed to the pharmacy'],
                     [46, 'pharmacy', 'seen', null], [45, 'pharmacy', 'problem', 'Insurance needs prior authorization — Plan asks for PA form for 10 mg.'],
                     [40, 'home', 'note', 'Peggy has 4 days of 5 mg left. Can we keep giving 5 mg until approved?']]);
                $rx(4, 'Tiotropium inhaler', ['status' => 'delivered', 'order_type' => 'refill', 'route_to' => 'pharmacy', 'requested_by' => $owner->id, 'provider_id' => null,
                    'sent_at' => now()->subDays(2), 'sent_via' => 'email', 'pharmacy_seen_at' => now()->subDays(2), 'filled_at' => now()->subDay(), 'delivered_at' => now()->subHours(3)],
                    [[48, 'home', 'requested', null], [48, 'home', 'sent', 'Secure link emailed to the pharmacy'], [40, 'pharmacy', 'received', null],
                     [24, 'pharmacy', 'filled', null], [3, 'pharmacy', 'delivered', 'Left with caregiver at the door, signed by Grace.']]);
                $rx(3, 'Carbidopa-Levodopa', ['status' => 'completed', 'order_type' => 'refill', 'signed_at' => now()->subDays(9), 'signed_name' => $prov->name,
                    'sent_at' => now()->subDays(9), 'sent_via' => 'fax', 'filled_at' => now()->subDays(8), 'delivered_at' => now()->subDays(7),
                    'completed_at' => now()->subDays(7), 'quantity_received' => 90, 'received_by' => $owner->id],
                    [[216, 'provider', 'signed', null], [215, 'provider', 'sent', 'Faxed (PDF printed and faxed)'], [192, 'pharmacy', 'filled', null],
                     [170, 'pharmacy', 'delivered', null], [168, 'home', 'completed', '90 received.']]);
            }

            // Today's visits: one done, one in progress, three scheduled
            $visit = fn ($c, $cg, $status, array $extra = []) => Visit::withoutGlobalScopes()->forceCreate($extra + [
                'organization_id' => $org, 'client_id' => $c->id, 'facility_id' => $facility->id, 'caregiver_id' => $cg->id,
                'visit_date' => now(config('app.local_timezone'))->toDateString(), 'start_time' => now(), 'status' => $status, 'activity' => 'Personal care',
            ]);
            $done = $visit($clients[0], $cg1, 'completed', ['check_in_time' => now()->setTime(7, 30), 'check_out_time' => now()->setTime(9, 0),
                'check_in_location_status' => 'ok', 'check_out_location_status' => 'ok', 'duration_minutes' => 90]);
            DB::table('care_logs')->insert(['visit_id' => $done->id, 'notes' => 'Peggy ate all of her breakfast, walked to the living room with her walker, and was in good spirits. BP 132/78.',
                'adls' => json_encode(['bathing' => 'Standby assist', 'dressing' => 'Limited assist']), 'vitals' => json_encode(['blood_pressure' => '132/78', 'pulse' => '72']),
                'created_at' => now(), 'updated_at' => now()]);
            $visit($clients[1], $cg1, 'in_progress', ['check_in_time' => now()->subMinutes(40), 'check_in_location_status' => 'ok']);
            foreach ([2, 3, 4] as $i) {
                $visit($clients[$i], $i === 4 ? $cg2 : $cg1, 'scheduled');
            }

            // An incident for the owner to review
            DB::table('incident_reports')->insert(['facility_id' => $facility->id, 'client_id' => $clients[3]->id, 'reported_by' => $cg2->id,
                'incident_type' => 'Fall', 'severity' => 'low', 'location' => 'Bedroom', 'incident_datetime' => now()->subDay()->setTime(22, 15),
                'description' => 'Harold slid from the edge of his bed to the floor while getting up. No injury seen. Helped up with two staff.',
                'immediate_action' => 'Checked for injury, vitals normal, bed lowered, family called.', 'family_notified' => true, 'status' => 'open',
                'created_at' => now()->subDay(), 'updated_at' => now()->subDay()]);

            // Care plans: two active, one draft
            $plan = fn ($c, $status, $sections) => CarePlan::forceCreate([
                'client_id' => $c->id, 'facility_id' => $facility->id, 'version' => 1, 'status' => $status, 'plan_type' => 'full',
                'move_in_date' => now()->subMonths(8)->toDateString(), 'medication_support' => 'administration', 'participants' => 'Resident, family, owner',
                'sections' => $sections, 'emergency_evacuation' => 'Needs one staff to guide out of the home.',
                'effective_date' => $status === 'active' ? now()->subMonths(11)->toDateString() : null,
                'next_review_date' => $status === 'active' ? now()->addDays(20)->toDateString() : null, 'review_reason' => 'Annual review',
                'provider_signed_name' => $status === 'active' ? 'Demo Owner' : null, 'provider_signed_at' => $status === 'active' ? now()->subMonths(11) : null,
                'resident_signed_name' => $status === 'active' ? $c->name : null, 'resident_signed_relationship' => $status === 'active' ? 'Self' : null,
                'resident_signed_at' => $status === 'active' ? now()->subMonths(11) : null,
            ]);
            $plan($clients[0], 'active', [
                'cognition' => ['needs' => 'Short-term memory loss. Needs cues for daily routine.', 'support' => 'Gentle reminders, keep routine the same.', 'how_often' => 'Throughout the day'],
                'mobility' => ['needs' => 'Walker for all walking.', 'support' => 'Standby assist on transfers.', 'who' => 'All caregivers', 'how_often' => 'Every transfer'],
                'eating' => ['preferences' => 'Likes oatmeal and tea. Dislikes fish.', 'support' => 'Set up meals, cut food.'],
            ]);
            $plan($clients[1], 'active', [
                'health' => ['needs' => 'Diabetes. Check blood sugar before breakfast.', 'support' => 'Report readings under 70 or over 300 to the nurse right away.'],
                'eating' => ['needs' => 'Diabetic diet.', 'preferences' => 'Enjoys ugali and greens.'],
            ]);
            $plan($clients[2], 'draft', ['health' => ['needs' => 'Heart failure. Weigh every morning.', 'support' => 'Report weight gain of 3 lb in a day.']]);

            // Today's care checklist: some tasks done, one refused
            $today = now(config('app.local_timezone'))->toDateString();
            foreach ([['cognition', 'Memory and decision making', 'done', null, 3], ['mobility', 'Mobility and transfers', 'done', null, 2],
                      ['eating', 'Eating and nutrition', 'refused', 'Not hungry at breakfast; offered toast and tea at 10', 1]] as [$key, $label, $st, $note, $hrs]) {
                \App\Models\CareTaskCheck::create(['facility_id' => $facility->id, 'client_id' => $clients[0]->id, 'section_key' => $key, 'task_label' => $label,
                    'care_date' => $today, 'status' => $st, 'note' => $note, 'user_id' => $cg1->id, 'checked_at' => now()->subHours($hrs)]);
            }

            // Private-pay invoices to the family: last month paid, this month waiting
            $tz = config('app.local_timezone');
            foreach ([[now($tz)->subMonthNoOverflow()->startOfMonth(), 'paid'], [now($tz)->startOfMonth(), 'sent']] as $n => [$month, $st]) {
                $items = [['description' => 'Room, board and care — ' . $month->format('F Y'), 'qty' => 1, 'unit_cents' => 650000],
                          ['description' => 'Incontinence supplies', 'qty' => 2, 'unit_cents' => 4550]];
                $total = \App\Models\Invoice::totalOf($items);
                \App\Models\Invoice::create(['facility_id' => $facility->id, 'client_id' => $clients[0]->id, 'number' => 'INV-' . (1001 + $n),
                    'bill_to_name' => 'Karen Olsen', 'bill_to_email' => $login('family'), 'issue_date' => $month->toDateString(),
                    'due_date' => $month->copy()->addDays(14)->toDateString(), 'period_start' => $month->toDateString(),
                    'period_end' => $month->copy()->endOfMonth()->toDateString(), 'items' => $items, 'total_cents' => $total,
                    'amount_paid_cents' => $st === 'paid' ? $total : 0, 'status' => $st, 'sent_at' => $month,
                    'paid_at' => $st === 'paid' ? $month->copy()->addDays(5) : null, 'paid_method' => $st === 'paid' ? 'check' : null]);
            }

            // Family member and a signed provider note
            $user(['name' => 'Karen Olsen', 'email' => $login('family'), 'role' => 'family', 'facility_id' => $facility->id, 'client_id' => $clients[0]->id, 'relationship' => 'Daughter']);
            $pv = $visit($clients[0], $cg1, 'completed', ['provider_id' => $prov->id, 'caregiver_id' => null, 'visit_date' => now()->subDays(3)->toDateString(), 'activity' => 'Provider visit']);
            ProviderNote::forceCreate(['visit_id' => $pv->id, 'client_id' => $clients[0]->id, 'provider_id' => $prov->id, 'status' => 'signed', 'signed_at' => now()->subDays(3),
                'chief_complaint' => 'Routine 60-day visit', 'subjective' => 'No new complaints. Sleeping well.', 'objective' => 'BP 134/80, HR 70. Alert, pleasant.',
                'assessment' => 'Hypertension, controlled. Dementia, stable.', 'plan' => 'Continue lisinopril and donepezil. Recheck in 60 days.',
                'note' => 'Routine 60-day visit. Hypertension controlled. Dementia stable. Continue current medications.']);
        });

        $this->info('Demo home ready: ' . self::NAME);
        $this->table(['Who', 'Sign-in email'], [
            ['Facility owner', $login('owner')], ['Caregiver', $login('caregiver')], ['Night caregiver', $login('caregiver2')],
            ['Family (daughter)', $login('family')], ['Provider', $login('provider')],
        ]);
        $this->warn("Password for all demo logins: {$password}");
        $this->line('Save it in your password app now; it is not shown again. Sign-in codes go to your own inbox.');

        return self::SUCCESS;
    }

    private function wipe(Facility $f, array $emails): void
    {
        DB::transaction(function () use ($f, $emails) {
            $clientIds = Client::withoutGlobalScopes()->where('facility_id', $f->id)->pluck('id');
            $visitIds = Visit::withoutGlobalScopes()->where('facility_id', $f->id)->pluck('id');
            $userIds = User::whereIn('email', $emails)->orWhere('facility_id', $f->id)->pluck('id');
            DB::table('care_logs')->whereIn('visit_id', $visitIds)->delete();
            DB::table('claims')->whereIn('visit_id', $visitIds)->delete();
            DB::table('provider_notes')->whereIn('visit_id', $visitIds)->delete();
            DB::table('emar_administrations')->where('facility_id', $f->id)->delete();
            DB::table('incident_reports')->where('facility_id', $f->id)->delete();
            DB::table('alerts')->where('facility_id', $f->id)->delete();
            DB::table('care_plans')->where('facility_id', $f->id)->delete();
            foreach (['care_task_checks', 'invoices', 'care_watch_flags', 'medication_stock_events', 'resident_profiles', 'pharmacy_order_events', 'pharmacies'] as $t) {
                if (\Illuminate\Support\Facades\Schema::hasTable($t)) {
                    DB::table($t)->where('facility_id', $f->id)->delete();
                }
            }
            DB::table('pharmacy_orders')->whereIn('client_id', $clientIds)->delete();
            DB::table('medications')->whereIn('client_id', $clientIds)->delete();
            DB::table('visits')->whereIn('id', $visitIds)->delete();
            DB::table('clients')->whereIn('id', $clientIds)->delete();
            DB::table('caregivers')->where('facility_id', $f->id)->delete();
            DB::table('facility_provider')->where('facility_id', $f->id)->delete();
            DB::table('legal_acceptances')->whereIn('user_id', $userIds)->delete();
            DB::table('users')->whereIn('id', $userIds)->where('role', '!=', 'super_admin')->delete();
            $f->delete();
        });
    }
}
