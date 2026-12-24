<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentWebhook extends Model
{
    protected $fillable = [
        'gateway',
        'event_id',
        'merchant_order_id',
        'merchant_subscription_id',
        'event',
        'status',
        'user_id',
        'plan_id',
        'payload_json',
        'auth_ok',
        'processed',
        'process_note',
    ];

    protected function casts(): array
    {
        return [
            'auth_ok' => 'boolean',
            'processed' => 'boolean',
        ];
    }
}
