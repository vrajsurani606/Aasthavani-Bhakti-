<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'razorpay_plan_id',
        'description',
        'price',
        'trial_price',
        'currency',
        'billing_interval',
        'duration_days',
        'trial_duration_days',
        'has_audio_access',
        'has_video_access',
        'has_download',
        'max_devices',
        'is_active',
        'display_order',
        'badge',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'trial_price' => 'decimal:2',
            'duration_days' => 'integer',
            'trial_duration_days' => 'integer',
            'has_audio_access' => 'boolean',
            'has_video_access' => 'boolean',
            'has_download' => 'boolean',
            'max_devices' => 'integer',
            'is_active' => 'boolean',
            'display_order' => 'integer',
        ];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }
}
