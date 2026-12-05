<?php

namespace App\Services;

use App\Models\Claim;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Sends claims to insurance through a clearinghouse.
 *
 * TEST mode (default, config/billing.php): nothing leaves KassCare. The claim
 * gets a TEST- number and is marked as a test, and the provider records the
 * outcome by hand. No made-up "paid" or "denied" results.
 *
 * LIVE mode: turned on only after a real clearinghouse (Office Ally,
 * Availity, Claim.MD …) is connected here, with a signed BAA.
 */
class ClearinghouseService
{
    public function isLive(): bool
    {
        return config('billing.clearinghouse_mode') === 'live';
    }

    /**
     * Submit a claim. Returns the tracking number.
     */
    public function submit(Claim $claim): string
    {
        if ($this->isLive()) {
            // Safety stop: live sending is not connected yet.
            throw new RuntimeException('Live clearinghouse is not connected yet. Set CLEARINGHOUSE_MODE=test.');
        }

        return 'TEST-' . strtoupper(Str::random(10));
    }
}
