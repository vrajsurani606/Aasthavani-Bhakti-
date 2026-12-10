<?php

namespace App\Console\Commands;

use App\Models\Subscription;
use App\Services\Subscription\EntitlementService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ProcessAutoPayRecurringDebitsCommand extends Command
{
    protected $signature = 'autopay:process-recurring';

    protected $description = 'Inspect due auto-renew subscriptions for scheduled AutoPay recurring processing.';

    public function handle(EntitlementService $entitlementService): int
    {
        $due = Subscription::with(['user', 'plan'])
            ->where('auto_renew', true)
            ->whereIn('status', ['active', 'trial'])
            ->where('ends_at', '<=', now())
            ->get();

        $processed = 0;
        foreach ($due as $sub) {
            if (! $sub->gateway_subscription_id) {
                $sub->update(['status' => 'expired']);
                continue;
            }

            Log::info('AutoPay recurring check queued for gateway mandate', [
                'subscription_id' => $sub->id,
                'user_id' => $sub->user_id,
                'gateway_subscription_id' => $sub->gateway_subscription_id,
            ]);
            $processed++;
        }

        $this->info("Checked {$due->count()} due subscriptions ({$processed} recurring mandates queued).");

        return self::SUCCESS;
    }
}
