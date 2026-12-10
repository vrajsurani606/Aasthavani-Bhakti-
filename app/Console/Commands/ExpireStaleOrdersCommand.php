<?php

namespace App\Console\Commands;

use App\Models\PaymentTransaction;
use Illuminate\Console\Command;

class ExpireStaleOrdersCommand extends Command
{
    protected $signature = 'payment:expire-stale-orders';

    protected $description = 'Mark stale pending payment orders as failed leads after 30 minutes.';

    public function handle(): int
    {
        $stale = PaymentTransaction::where('status', 'pending')
            ->where('created_at', '<=', now()->subMinutes(30))
            ->get();

        $count = 0;
        foreach ($stale as $order) {
            $meta = is_array($order->metadata) ? $order->metadata : [];
            $meta['is_lead'] = true;
            $meta['follow_up'] = $meta['follow_up'] ?? false;
            $meta['error_code'] = $meta['error_code'] ?? 'ORDER_EXPIRED';
            $meta['error_message'] = $meta['error_message'] ?? 'Checkout expired before payment completion.';
            $meta['expired_at'] = now()->toIso8601String();

            $order->update([
                'status' => 'failed',
                'metadata' => $meta,
            ]);
            $count++;
        }

        $this->info("Marked {$count} stale pending orders as leads.");

        return self::SUCCESS;
    }
}
