<?php

namespace App\Services\Billing;

use App\Models\Claim;
use RuntimeException;

/**
 * Builds a standard X12 837P (005010X222A1) professional claim file for one
 * KassCare claim: billing provider (the provider, billing as an individual),
 * subscriber/patient, payer, one service line for the visit code.
 *
 * CLM01 (patient control number) is the KassCare claim number, so responses
 * and payments can be matched back to the claim.
 */
class Claim837P
{
    private array $segments = [];

    public function build(Claim $claim, bool $production = false): string
    {
        $claim->loadMissing(['client', 'insurance', 'provider', 'visit', 'providerNote']);

        $provider = $claim->provider;
        $insurance = $claim->insurance;
        $client = $claim->client;

        if (! $provider || ! $insurance || ! $client) {
            throw new RuntimeException('Claim needs a provider, a patient and an insurance.');
        }

        $cfg = config('billing.claimmd');
        $now = now();
        $control = str_pad((string) ($claim->id % 1000000000), 9, '0', STR_PAD_LEFT);
        $self = $insurance->subscriber_relationship === 'self';

        // ISA has fixed-width fields.
        $this->segments = [];
        $isa = implode('*', [
            'ISA', '00', str_repeat(' ', 10), '00', str_repeat(' ', 10),
            'ZZ', str_pad(substr($this->clean($cfg['submitter_id']), 0, 15), 15),
            'ZZ', str_pad(substr($this->clean($cfg['receiver_id']), 0, 15), 15),
            $now->format('ymd'), $now->format('Hi'), '^', '00501', $control, '0',
            $production ? 'P' : 'T', ':',
        ]) . '~';

        $this->seg('GS', 'HC', $cfg['submitter_id'], $cfg['receiver_id'], $now->format('Ymd'), $now->format('Hi'), (string) (int) $control, 'X', '005010X222A1');
        $stStart = count($this->segments);
        $this->seg('ST', '837', '0001', '005010X222A1');
        $this->seg('BHT', '0019', '00', $claim->claim_number, $now->format('Ymd'), $now->format('Hi'), 'CH');

        // 1000A submitter, 1000B receiver
        $this->seg('NM1', '41', '2', $cfg['submitter_name'], '', '', '', '', '46', $cfg['submitter_id']);
        $this->seg('PER', 'IC', $cfg['contact_name'], 'TE', preg_replace('/\D/', '', (string) $cfg['contact_phone']));
        $this->seg('NM1', '40', '2', $cfg['receiver_name'], '', '', '', '', '46', $cfg['receiver_id']);

        // 2000A / 2010AA billing provider (individual)
        [$provLast, $provFirst] = $this->splitName($provider->billing_name ?: $provider->name);
        $this->seg('HL', '1', '', '20', '1');
        if ($provider->taxonomy_code) {
            $this->seg('PRV', 'BI', 'PXC', $provider->taxonomy_code);
        }
        $this->seg('NM1', '85', '1', $provLast, $provFirst, '', '', '', 'XX', $provider->npi);
        $this->seg('N3', $provider->billing_address);
        $this->seg('N4', $provider->billing_city, strtoupper((string) $provider->billing_state), preg_replace('/\D/', '', (string) $provider->billing_zip));
        $this->seg('REF', 'EI', preg_replace('/\D/', '', (string) $provider->tax_id));

        // 2000B subscriber
        $this->seg('HL', '2', '1', '22', $self ? '0' : '1');
        $this->seg('SBR', $insurance->priority === 'secondary' ? 'S' : 'P', $self ? '18' : '', $insurance->group_number ?? '', '', '', '', '', '', $this->filingIndicator($insurance->plan_type));

        [$subLast, $subFirst] = $this->splitName($self ? $client->name : ($insurance->subscriber_name ?: $client->name));
        $this->seg('NM1', 'IL', '1', $subLast, $subFirst, '', '', '', 'MI', $insurance->member_id);
        if ($self) {
            $this->addressAndDemographics($insurance, $client->date_of_birth, $client->gender);
        } elseif ($insurance->subscriber_dob) {
            $this->seg('DMG', 'D8', $insurance->subscriber_dob->format('Ymd'), $this->sex($insurance->subscriber_sex));
        }

        // 2010BB payer
        $this->seg('NM1', 'PR', '2', $insurance->payer_name, '', '', '', '', 'PI', $insurance->payer_id);

        // 2000C patient (only when the patient is not the policy holder)
        if (! $self) {
            $this->seg('HL', '3', '2', '23', '0');
            $this->seg('PAT', ['spouse' => '01', 'child' => '19'][$insurance->subscriber_relationship] ?? 'G8');
            [$patLast, $patFirst] = $this->splitName($client->name);
            $this->seg('NM1', 'QC', '1', $patLast, $patFirst);
            $this->addressAndDemographics($insurance, $client->date_of_birth, $client->gender);
        }

        // 2300 claim
        $charge = $this->amount($claim->billed_amount);
        $resend = (int) $claim->resubmission_count > 0 && $claim->payer_claim_number;
        $this->seg('CLM', $claim->claim_number, $charge, '', '', $claim->pos_code . ':B:' . ($resend ? '7' : '1'), 'Y', 'A', 'Y', 'Y');
        if ($resend) {
            $this->seg('REF', 'F8', $claim->payer_claim_number);
        }

        $codes = array_values(array_filter(array_map(fn ($c) => str_replace('.', '', strtoupper(trim((string) $c))), (array) $claim->icd_codes)));
        if (empty($codes)) {
            throw new RuntimeException('Claim needs at least one diagnosis code.');
        }
        $hi = ['HI'];
        foreach (array_slice($codes, 0, 12) as $i => $code) {
            $hi[] = ($i === 0 ? 'ABK' : 'ABF') . ':' . $code;
        }
        $this->segments[] = implode('*', $hi) . '~';

        // 2400 service line
        $pointers = implode(':', range(1, min(4, count($codes))));
        $this->seg('LX', '1');
        $this->seg('SV1', 'HC:' . $claim->cpt_code, $charge, 'UN', '1', '', '', $pointers);
        $dos = $claim->visit?->visit_date ?? $claim->providerNote?->signed_at ?? $claim->created_at;
        $this->seg('DTP', '472', 'D8', \Illuminate\Support\Carbon::parse($dos)->format('Ymd'));

        $stCount = count($this->segments) - $stStart + 1; // ST..SE inclusive
        $this->seg('SE', (string) $stCount, '0001');
        $this->seg('GE', '1', (string) (int) $control);
        $this->seg('IEA', '1', $control);

        return $isa . implode('', $this->segments);
    }

    private function addressAndDemographics($insurance, $dob, $gender): void
    {
        $this->seg('N3', $insurance->subscriber_address);
        $this->seg('N4', $insurance->subscriber_city, strtoupper((string) $insurance->subscriber_state), preg_replace('/\D/', '', (string) $insurance->subscriber_zip));
        if ($dob) {
            $this->seg('DMG', 'D8', \Illuminate\Support\Carbon::parse($dob)->format('Ymd'), $this->sex($gender));
        }
    }

    private function filingIndicator(?string $planType): string
    {
        return [
            'medicaid' => 'MC',
            'medicare' => 'MB',
            'medicare_advantage' => '16',
            'commercial' => 'CI',
        ][$planType] ?? 'ZZ';
    }

    private function sex(?string $value): string
    {
        $v = strtoupper(substr((string) $value, 0, 1));

        return in_array($v, ['M', 'F'], true) ? $v : 'U';
    }

    /** "Mary Ann Smith" -> ["SMITH", "MARY ANN"] */
    private function splitName(?string $name): array
    {
        $parts = preg_split('/\s+/', trim((string) $name)) ?: [];
        if (count($parts) < 2) {
            return [$parts[0] ?? '', ''];
        }
        $last = array_pop($parts);

        return [$last, implode(' ', $parts)];
    }

    private function amount($value): string
    {
        $v = round((float) $value, 2);

        return rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.');
    }

    /** Remove X12 separator characters and extra spaces; upper case. */
    private function clean($value): string
    {
        $v = strtoupper(trim((string) $value));
        $v = str_replace(['*', '~', ':', '^'], ' ', $v);

        return preg_replace('/\s+/', ' ', $v);
    }

    private function seg(string $id, ...$elements): void
    {
        $elements = array_map(fn ($e) => $id === 'SV1' || $id === 'CLM' ? $this->cleanKeepColon($e) : $this->clean($e), $elements);
        // drop empty trailing elements
        while ($elements && end($elements) === '') {
            array_pop($elements);
        }
        $this->segments[] = $id . ($elements ? '*' . implode('*', $elements) : '') . '~';
    }

    /** SV1-01 and CLM-05 are composite (use ':'), so keep colons there. */
    private function cleanKeepColon($value): string
    {
        $v = strtoupper(trim((string) $value));
        $v = str_replace(['*', '~', '^'], ' ', $v);

        return preg_replace('/\s+/', ' ', $v);
    }
}
