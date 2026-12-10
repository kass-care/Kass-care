<?php

namespace App\Services\Billing;

use App\Models\Claim;
use App\Models\IntegrationState;
use Illuminate\Support\Carbon;

/**
 * Pulls news from Claim.MD into KassCare:
 *  1. claim responses: accepted, or rejected with the reason
 *  2. remittances (ERA): what each insurer paid, wrote off, or denied
 * Claims are matched by the patient control number, which is the KassCare
 * claim number we put in the 837 file.
 */
class ClearinghouseSync
{
    public function __construct(private ClaimMdClient $client)
    {
    }

    public function syncResponses(): int
    {
        $last = IntegrationState::get('claimmd.last_responseid', '0');
        $reply = $this->client->responses($last);
        $updated = 0;

        foreach (ClaimMdClient::records($reply, ['status']) as $record) {
            $claim = $this->findClaim($record);
            if (! $claim) {
                continue;
            }

            $status = strtoupper((string) ($record['status'] ?? ''));
            $messages = $this->messages($record);

            if ($status === 'R') {
                // Rejected before reaching the payer: back to the provider to fix.
                $claim->update([
                    'status' => 'denied',
                    'denied_at' => now(),
                    'clearinghouse_status' => 'rejected',
                    'clearinghouse_message' => $messages,
                    'denial_reason' => 'Rejected by clearinghouse: ' . mb_substr($messages ?: 'see message', 0, 200),
                ]);
            } else {
                $claim->update([
                    'clearinghouse_status' => 'accepted',
                    'clearinghouse_message' => $messages,
                    'payer_claim_number' => $record['payer_icn'] ?? $record['sender_icn'] ?? $claim->payer_claim_number,
                ]);
            }
            $updated++;
        }

        $newLast = ClaimMdClient::find($reply, 'last_responseid');
        if ($newLast !== null && $newLast !== '') {
            IntegrationState::put('claimmd.last_responseid', (string) $newLast);
        }

        return $updated;
    }

    public function syncPayments(): int
    {
        $list = $this->client->eraList();
        $updated = 0;

        foreach (ClaimMdClient::records($list, ['eraid']) as $era) {
            $detail = $this->client->eraDetail((string) $era['eraid']);

            foreach (ClaimMdClient::records($detail, ['pcn']) as $paid) {
                $claim = Claim::where('claim_number', $paid['pcn'])->where('is_test', false)->first();
                if (! $claim) {
                    continue;
                }

                [$writeOff, $patient, $codes] = $this->adjustments($paid);
                $amount = (float) ($paid['total_paid'] ?? $paid['paid'] ?? 0);
                $denied = in_array((string) ($paid['status_code'] ?? ''), ['4'], true);

                $claim->update(array_filter([
                    'status' => $denied ? 'denied' : 'paid',
                    'paid_at' => $denied ? null : now(),
                    'denied_at' => $denied ? now() : null,
                    'paid_amount' => $denied ? 0 : $amount,
                    'adjustment_amount' => $writeOff,
                    'patient_responsibility' => $patient,
                    'payment_reference' => $era['check_number'] ?? null,
                    'payment_date' => $this->date($era['paid_date'] ?? null),
                    'payer_claim_number' => $paid['payer_icn'] ?? $claim->payer_claim_number,
                    'denial_reason' => $denied ? 'Denied by payer. Adjustment codes: ' . ($codes ?: 'none sent') : null,
                    'clearinghouse_status' => $denied ? 'denied' : 'paid',
                ], fn ($v) => $v !== null) + ($denied ? [] : ['denial_reason' => null]));
                $updated++;
            }
        }

        return $updated;
    }

    private function findClaim(array $record): ?Claim
    {
        foreach (['pcn', 'remote_claimid', 'claimid'] as $key) {
            if (! empty($record[$key])) {
                $claim = Claim::where('claim_number', $record[$key])->where('is_test', false)->first();
                if ($claim) {
                    return $claim;
                }
            }
        }

        return null;
    }

    private function messages(array $record): string
    {
        $texts = array_map(
            fn ($m) => trim((string) ($m['message'] ?? '')),
            ClaimMdClient::records($record, ['message'])
        );

        return implode(' | ', array_unique(array_filter($texts)));
    }

    /** Sum adjustments: PR = patient owes, everything else = written off. */
    private function adjustments(array $paid): array
    {
        $writeOff = 0.0;
        $patient = 0.0;
        $codes = [];
        foreach (ClaimMdClient::records($paid, ['group', 'amount']) as $adj) {
            $amount = (float) $adj['amount'];
            $codes[] = $adj['group'] . '-' . ($adj['code'] ?? '?');
            if (strtoupper((string) $adj['group']) === 'PR') {
                $patient += $amount;
            } else {
                $writeOff += $amount;
            }
        }

        return [round($writeOff, 2), round($patient, 2), implode(', ', array_unique($codes))];
    }

    private function date($value): ?string
    {
        if (! $value) {
            return null;
        }
        foreach (['m-d-Y', 'Y-m-d', 'Ymd', 'm/d/Y'] as $format) {
            try {
                return Carbon::createFromFormat($format, (string) $value)->toDateString();
            } catch (\Throwable $e) {
            }
        }

        return null;
    }
}
