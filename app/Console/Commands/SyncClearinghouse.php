<?php

namespace App\Console\Commands;

use App\Services\Billing\ClearinghouseSync;
use App\Services\ClearinghouseService;
use Illuminate\Console\Command;

/**
 * php artisan kasscare:clearinghouse-sync
 * Collects claim answers and payments from Claim.MD (runs every 30 minutes).
 */
class SyncClearinghouse extends Command
{
    protected $signature = 'kasscare:clearinghouse-sync';

    protected $description = 'Collect claim responses and payments (ERAs) from Claim.MD';

    public function handle(ClearinghouseService $service, ClearinghouseSync $sync): int
    {
        if (! $service->isLive()) {
            $this->line('Not syncing: ' . $service->whyNotLive());

            return self::SUCCESS;
        }

        $responses = $sync->syncResponses();
        $payments = $sync->syncPayments();
        $this->info("Updated {$responses} claim(s) from responses and {$payments} from payments.");

        return self::SUCCESS;
    }
}
