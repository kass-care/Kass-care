<?php

namespace App\Support;

use App\Models\CarePlan;
use App\Models\Client;
use App\Models\ResidentProfile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** The admission checklist: what is done and what is still missing for a resident. */
class Admission
{
    public const STEPS = [
        1 => 'Resident',
        2 => 'Contacts and wishes',
        3 => 'Care needs',
        4 => 'Medicines',
        5 => 'Documents and agreement',
        6 => 'Review',
    ];

    /** @return array<int, array{key:string,label:string,done:bool,step:int}> */
    public static function checklist(Client $client, ?ResidentProfile $p = null): array
    {
        $p ??= ResidentProfile::for($client);
        $docs = Schema::hasTable('patient_documents')
            ? DB::table('patient_documents')->where('patient_id', $client->id)->pluck('category')->map(fn ($c) => strtolower((string) $c))->all()
            : [];
        $hasDoc = fn (string $cat) => in_array(strtolower($cat), $docs, true);

        $done = [
            'details' => $client->name && $client->date_of_birth && ($client->room ?? null) && $client->photo,
            'contacts' => count($p->contactList()) > 0,
            'code_status' => $p->code_status && $p->code_status !== 'unknown',
            'polst' => $p->polst_on_file || trim((string) $p->advance_directive) !== '' || $hasDoc('POLST') || $hasDoc('Advance directive'),
            'care_needs' => $p->diet && $p->mobility && $p->fall_risk,
            'med_check' => (bool) $p->meds_reconciled_at,
            'agreement' => Schema::hasTable('admission_packets') && DB::table('admission_packets')->where('client_id', $client->id)
                ->where(fn ($q) => $q->whereNotNull('signed_at')->orWhere('status', 'signed'))->exists(),
            'care_plan' => CarePlan::where('client_id', $client->id)->exists(),
        ];
        $step = ['details' => 1, 'contacts' => 2, 'code_status' => 2, 'polst' => 2, 'care_needs' => 3, 'med_check' => 4, 'agreement' => 5, 'care_plan' => 6];

        $items = [];
        foreach (config('admission.checklist') as $key => $label) {
            $isDoc = str_starts_with($key, 'doc:');
            $items[] = [
                'key' => $key,
                'label' => $label,
                'done' => $isDoc ? $hasDoc(substr($key, 4)) : (bool) ($done[$key] ?? false),
                'step' => $isDoc ? 5 : ($step[$key] ?? 6),
            ];
        }

        return $items;
    }

    public static function percent(array $items): int
    {
        return $items ? (int) round(100 * collect($items)->where('done', true)->count() / count($items)) : 0;
    }
}
