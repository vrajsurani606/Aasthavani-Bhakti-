<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TrialClaim extends Model
{
    protected $fillable = [
        'phone_hash',
        'first_user_id',
        'plan_id',
        'claimed_at',
    ];

    protected function casts(): array
    {
        return [
            'claimed_at' => 'datetime',
        ];
    }

    public static function hashPhone(?string $countryCode, ?string $phone): ?string
    {
        $cc = preg_replace('/[^0-9+]/', '', (string) ($countryCode ?: '+91'));
        if (! str_starts_with($cc, '+')) {
            $cc = '+' . ltrim($cc, '+');
        }
        $ccDigits = ltrim($cc, '+');
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if ($digits === '') {
            return null;
        }
        if ($ccDigits !== '' && strlen($digits) > 10 && str_starts_with($digits, $ccDigits)) {
            $digits = substr($digits, strlen($ccDigits));
        }
        $digits = ltrim($digits, '0');
        if ($digits === '') {
            return null;
        }

        return hash('sha256', strtolower($cc . '|' . $digits));
    }
}
