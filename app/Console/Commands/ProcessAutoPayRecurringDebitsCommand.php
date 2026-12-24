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

    public function handle(EntitlementService $entitlementService, \App\Services\Payment\RazorpayService $razorpayService): int
    {
        $due = Subscription::with(['user', 'plan'])
            ->where('auto_renew', true)
            ->whereIn('status', ['active', 'trial', 'expired'])
            ->where('ends_at', '<=', now())
            ->get();

        $keyId = (string) (\App\Models\AppSetting::get('razorpay_key_id') ?: config('services.razorpay.key_id'));
        $keySecret = (string) (\App\Models\AppSetting::get('razorpay_key_secret') ?: config('services.razorpay.key_secret'));

        $processed = 0;
        foreach ($due as $sub) {
            if (! $sub->gateway_subscription_id) {
                $sub->update(['status' => 'expired']);
                continue;
            }

            if (! $razorpayService->isSandboxGateway() && str_starts_with($sub->gateway_subscription_id, 'sub_')) {
                try {
                    $resp = \Illuminate\Support\Facades\Http::withBasicAuth($keyId, $keySecret)
                        ->timeout(10)
                        ->get("https://api.razorpay.com/v1/subscriptions/{$sub->gateway_subscription_id}");
                    if ($resp->successful()) {
                        $gwStatus = strtolower((string) $resp->json('status', ''));
                        if (in_array($gwStatus, ['cancelled', 'completed', 'expired'], true)) {
                            $entitlementService->cancelFromWebhook($sub, ['sync_status' => $gwStatus]);
                            continue;
                        }
                        if ($gwStatus === 'halted') {
                            $entitlementService->markPastDueFromWebhook($sub, ['sync_status' => $gwStatus]);
                            continue;
                        }
                    }
                } catch (\Throwable $e) {
                    Log::warning('Gateway subscription sync failed', ['subscription_id' => $sub->id, 'error' => $e->getMessage()]);
                }
            }

            // Expire local entitlement cleanly after grace window if no renewal charge settled
            if ($sub->ends_at && $sub->ends_at->lt(now()->subHours(24))) {
                $sub->update(['status' => 'past_due']);
            }
            $processed++;
        }

        $this->info("Checked {$due->count()} due subscriptions ({$processed} recurring mandates synced).");

        return self::SUCCESS;
    }
}
