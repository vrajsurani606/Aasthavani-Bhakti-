<?php

namespace App\Console\Commands;

use App\Models\PaymentTransaction;
use Illuminate\Console\Command;

class ExpireStaleOrdersCommand extends Command
{
    protected $signature = 'payment:expire-stale-orders';

    protected $description = 'Mark stale pending payment orders as failed leads after 30 minutes.';

    public function handle(\App\Services\Payment\RazorpayService $razorpayService): int
    {
        $stale = PaymentTransaction::where('status', 'pending')
            ->where('created_at', '<=', now()->subMinutes(30))
            ->get();

        $keyId = (string) (\App\Models\AppSetting::get('razorpay_key_id') ?: config('services.razorpay.key_id'));
        $keySecret = (string) (\App\Models\AppSetting::get('razorpay_key_secret') ?: config('services.razorpay.key_secret'));
        $webhookSecret = (string) (\App\Models\AppSetting::get('razorpay_webhook_secret') ?: config('services.razorpay.webhook_secret'));

        $count = 0;
        foreach ($stale as $order) {
            // Reconcile against live Razorpay order/subscription before expiring slow UPI/mandate checkouts
            if ($order->gateway === 'razorpay' && ! $razorpayService->isSandboxGateway() && $order->gateway_order_id) {
                try {
                    if (str_starts_with($order->gateway_order_id, 'order_')) {
                        $resp = \Illuminate\Support\Facades\Http::withBasicAuth($keyId, $keySecret)
                            ->timeout(8)
                            ->get("https://api.razorpay.com/v1/orders/{$order->gateway_order_id}/payments");
                        if ($resp->successful()) {
                            foreach ($resp->json('items', []) as $p) {
                                if (strtolower((string) ($p['status'] ?? '')) === 'captured') {
                                    $payload = json_encode(['event' => 'payment.captured', 'payload' => ['payment' => ['entity' => $p]]]);
                                    $razorpayService->handleWebhookRequest($payload, ['razorpay_signature' => hash_hmac('sha256', $payload, $webhookSecret)]);
                                    continue 2;
                                }
                            }
                        }
                    } elseif (str_starts_with($order->gateway_order_id, 'sub_')) {
                        $subResp = \Illuminate\Support\Facades\Http::withBasicAuth($keyId, $keySecret)
                            ->timeout(8)
                            ->get("https://api.razorpay.com/v1/subscriptions/{$order->gateway_order_id}");
                        if ($subResp->successful()) {
                            $subData = $subResp->json();
                            $subStatus = strtolower((string) ($subData['status'] ?? ''));
                            if (in_array($subStatus, ['active', 'authenticated'], true)) {
                                // Reconcile paid invoices for this subscription so orders do not stall in pending
                                $invResp = \Illuminate\Support\Facades\Http::withBasicAuth($keyId, $keySecret)
                                    ->timeout(8)
                                    ->get('https://api.razorpay.com/v1/invoices', ['subscription_id' => $order->gateway_order_id]);
                                $reconciled = false;
                                if ($invResp->successful()) {
                                    foreach ($invResp->json('items', []) as $inv) {
                                        if (strtolower((string) ($inv['status'] ?? '')) === 'paid' && ! empty($inv['payment_id'])) {
                                            $payResp = \Illuminate\Support\Facades\Http::withBasicAuth($keyId, $keySecret)
                                                ->timeout(8)
                                                ->get("https://api.razorpay.com/v1/payments/{$inv['payment_id']}");
                                            $payEntity = $payResp->successful() ? $payResp->json() : [
                                                'id' => $inv['payment_id'],
                                                'subscription_id' => $order->gateway_order_id,
                                                'amount' => $inv['amount_paid'] ?? $inv['amount'] ?? 0,
                                                'currency' => $inv['currency'] ?? 'INR',
                                                'status' => 'captured',
                                            ];
                                            $payload = json_encode([
                                                'event' => 'subscription.activated',
                                                'payload' => [
                                                    'subscription' => ['entity' => $subData],
                                                    'payment' => ['entity' => $payEntity],
                                                ],
                                            ]);
                                            $razorpayService->handleWebhookRequest($payload, ['razorpay_signature' => hash_hmac('sha256', $payload, $webhookSecret)]);
                                            $reconciled = true;
                                            break;
                                        }
                                    }
                                }
                                if ($reconciled || $subStatus === 'active') {
                                    continue;
                                }
                            }
                        }
                    }
                } catch (\Throwable) {
                }
            }

            $expired = \Illuminate\Support\Facades\DB::transaction(function () use ($order) {
                $locked = PaymentTransaction::where('id', $order->id)->lockForUpdate()->first();
                if (! $locked || $locked->status !== 'pending') {
                    return false;
                }
                $meta = is_array($locked->metadata) ? $locked->metadata : [];
                $meta['is_lead'] = true;
                $meta['follow_up'] = $meta['follow_up'] ?? false;
                $meta['error_code'] = $meta['error_code'] ?? 'ORDER_EXPIRED';
                $meta['error_message'] = $meta['error_message'] ?? 'Checkout expired before payment completion.';
                $meta['expired_at'] = now()->toIso8601String();

                $locked->update([
                    'status' => 'failed',
                    'metadata' => $meta,
                ]);
                return true;
            });
            if ($expired) {
                $count++;
            }
        }

        $this->info("Marked {$count} stale pending orders as leads.");

        return self::SUCCESS;
    }
}
