<?php

namespace App\Services;

use App\Models\Claim;
use App\Services\Billing\Claim837P;
use App\Services\Billing\ClaimMdClient;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Sends claims to insurance through the clearinghouse (Claim.MD).
 *
 * TEST mode (default): nothing leaves KassCare. The claim gets a TEST- number.
 *
 * LIVE mode needs ALL of:
 *   CLEARINGHOUSE_MODE=live, BILLING_BAA_SIGNED=true and CLAIMMD_ACCOUNT_KEY.
 * That safety switch stops real patient data leaving before the HIPAA
 * Business Associate Agreements are signed.
 */
class ClearinghouseService
{
    public function __construct(
        private ?ClaimMdClient $client = null,
        private ?Claim837P $builder = null,
    ) {
        $this->client ??= new ClaimMdClient();
        $this->builder ??= new Claim837P();
    }

    public function isLive(): bool
    {
        return config('billing.clearinghouse_mode') === 'live'
            && config('billing.baa_signed') === true
            && $this->client->configured();
    }

    /** Why live sending is off, in plain words (null when live). */
    public function whyNotLive(): ?string
    {
        if (config('billing.clearinghouse_mode') !== 'live') {
            return 'Test mode is on (CLEARINGHOUSE_MODE is not "live").';
        }
        if (config('billing.baa_signed') !== true) {
            return 'Waiting for the signed HIPAA agreements (BILLING_BAA_SIGNED is not true).';
        }
        if (! $this->client->configured()) {
            return 'No Claim.MD account key is set.';
        }

        return null;
    }

    /** Submit a claim. Returns the tracking number. */
    public function submit(Claim $claim): string
    {
        if (! $this->isLive()) {
            return 'TEST-' . strtoupper(Str::random(10));
        }

        $x12 = $this->builder->build($claim, true);
        $reply = $this->client->uploadClaimFile($x12, $claim->claim_number . '.837');

        // The upload reply may carry Claim.MD's own id for the file/claim.
        $id = ClaimMdClient::find($reply, 'claimmd_id')
            ?? ClaimMdClient::find($reply, 'fileid')
            ?? ClaimMdClient::find($reply, 'inboundid');

        if ($id === null && ClaimMdClient::find($reply, 'error') !== null) {
            throw new RuntimeException('Claim.MD did not accept the file.');
        }

        return 'CMD-' . ($id ?? $claim->claim_number);
    }

    /** The 837P file for a claim (test envelope), to look at or upload by hand. */
    public function claimFile(Claim $claim): string
    {
        return $this->builder->build($claim, false);
    }
}
