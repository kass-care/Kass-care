<?php

namespace App\Support;

use App\Models\Client;
use App\Models\ResidentProfile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Everything a caregiver must know about one resident, on one card. */
class Kardex
{
    public static function for(Client $client): object
    {
        $profile = ResidentProfile::for($client);

        $diagnoses = DB::table('diagnoses')->where('client_id', $client->id)
            ->where(fn ($q) => $q->whereNull('status')->orWhereNotIn('status', ['resolved', 'inactive']))
            ->orderBy('diagnosis_name')->pluck('diagnosis_name')->filter()->values()->all();
        if (! $diagnoses && trim((string) $client->diagnosis) !== '') {
            $diagnoses = [trim((string) $client->diagnosis)];
        }

        $meds = DB::table('medications')->where('client_id', $client->id)->where('status', 'active')
            ->orderByDesc('is_prn')->orderBy('medication_name')->get()
            ->map(fn ($m) => (object) [
                'name' => $m->medication_name,
                'dose' => $m->dose,
                'route' => $m->route,
                'times' => $m->is_prn ? 'As needed' : (implode(', ', array_map(
                    fn ($t) => self::niceTime($t), (array) (json_decode((string) $m->emar_times, true) ?: []))) ?: (string) $m->frequency),
                'prn' => (bool) $m->is_prn,
                'controlled' => (bool) ($m->is_controlled ?? false),
                'instructions' => $m->instructions,
            ]);

        $age = $client->date_of_birth ? Carbon::parse($client->date_of_birth)->age : $client->age;
        $code = $profile->code_status;

        return (object) [
            'client' => $client,
            'profile' => $profile,
            'age' => $age,
            'code' => $code,
            'code_label' => $code && $code !== 'unknown' ? $profile->label('code_status') : 'Not recorded — ask the owner',
            'code_danger' => $code !== 'full_code',
            'allergies' => trim((string) $client->allergies) ?: null,
            'diagnoses' => $diagnoses,
            'meds' => $meds,
            'support' => CareTasks::tasksFor($client),
            'contacts' => array_values(array_filter($profile->contactList(),
                fn ($c) => mb_strtolower(trim($c['name'])) !== mb_strtolower(trim((string) $profile->legal_name)))),
            'complete' => Admission::percent(Admission::checklist($client, $profile)),
        ];
    }

    public static function niceTime($t): string
    {
        try {
            return Carbon::createFromFormat('H:i', substr((string) $t, 0, 5))->format('g:i A');
        } catch (\Throwable) {
            return (string) $t;
        }
    }
}
